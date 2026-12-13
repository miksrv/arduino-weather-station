import { serverSideTranslations } from 'next-i18next/pages/serverSideTranslations'

import { setLocale } from './applicationSlice'
import { prefetchQueries, preparePage } from './ssr'
import type { AppStore } from './store'

jest.mock('next-i18next/pages/serverSideTranslations', () => ({
    serverSideTranslations: jest.fn(async () => ({ _nextI18Next: 'translations' }))
}))

jest.mock('./api', () => ({
    API: { util: { getRunningQueriesThunk: () => 'running-queries' } }
}))

const makeStore = (running: Array<Promise<unknown>>) => {
    const dispatch = jest.fn((action: unknown) => (action === 'running-queries' ? running : action))

    return { store: { dispatch } as unknown as AppStore, dispatch }
}

describe('prefetchQueries', () => {
    afterEach(() => {
        jest.useRealTimers()
    })

    it('dispatches every action and waits for the running queries', async () => {
        let resolveQuery: () => void = () => undefined
        const query = new Promise<void>((resolve) => {
            resolveQuery = resolve
        })
        const { store, dispatch } = makeStore([query])

        let done = false
        const prefetch = prefetchQueries(store, ['a' as never, 'b' as never]).then(() => {
            done = true
        })

        expect(dispatch).toHaveBeenCalledWith('a')
        expect(dispatch).toHaveBeenCalledWith('b')

        await Promise.resolve()
        expect(done).toBe(false)

        resolveQuery()
        await prefetch
        expect(done).toBe(true)
    })

    it('does not fail when a query rejects', async () => {
        const { store } = makeStore([Promise.reject(new Error('API down'))])

        await expect(prefetchQueries(store, [])).resolves.toBeUndefined()
    })

    it('gives up after the timeout', async () => {
        jest.useFakeTimers()
        const { store } = makeStore([new Promise(() => undefined)])

        const prefetch = prefetchQueries(store, [], 1000)
        jest.advanceTimersByTime(1000)

        await expect(prefetch).resolves.toBeUndefined()
    })
})

describe('preparePage', () => {
    it('loads the translations, stores the locale and returns the translations', async () => {
        const { store, dispatch } = makeStore([])

        await expect(preparePage(store, 'ru')).resolves.toStrictEqual({ _nextI18Next: 'translations' })

        expect(serverSideTranslations).toHaveBeenCalledWith('ru', ['common'])
        expect(dispatch).toHaveBeenCalledWith(setLocale('ru'))
    })

    it('falls back to en and prefetches the given queries', async () => {
        const { store, dispatch } = makeStore([])

        await preparePage(store, undefined, ['a' as never])

        expect(serverSideTranslations).toHaveBeenCalledWith('en', ['common'])
        expect(dispatch).toHaveBeenCalledWith(setLocale('en'))
        expect(dispatch).toHaveBeenCalledWith('a')
    })

    it('skips the prefetch when there are no queries', async () => {
        const { store, dispatch } = makeStore([])

        await preparePage(store, 'en')

        expect(dispatch).not.toHaveBeenCalledWith('running-queries')
    })
})
