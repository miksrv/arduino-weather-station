/**
 * @jest-environment node
 */
import { configureStore } from '@reduxjs/toolkit'

import { API, REFETCH_STALE_AFTER_SECONDS } from './api'

const buildStore = () =>
    configureStore({
        middleware: (gDM) => gDM().concat(API.middleware),
        reducer: { application: () => ({ locale: 'ru' }), [API.reducerPath]: API.reducer }
    })

type TestStore = ReturnType<typeof buildStore>

const stores: TestStore[] = []

const createStore = (): TestStore => {
    const store = buildStore()

    stores.push(store)

    return store
}

describe('API refetch behaviour', () => {
    const fetchMock = jest.fn()
    const START = 1_700_000_000_000

    // Only the clock is faked: RTK Query compares ages through `new Date()`
    const advance = (seconds: number) => jest.setSystemTime(Date.now() + seconds * 1000)

    beforeEach(() => {
        jest.useFakeTimers({
            doNotFake: [
                'cancelAnimationFrame',
                'clearImmediate',
                'clearInterval',
                'clearTimeout',
                'hrtime',
                'nextTick',
                'performance',
                'queueMicrotask',
                'requestAnimationFrame',
                'setImmediate',
                'setInterval',
                'setTimeout'
            ],
            now: START
        })
        fetchMock.mockReset().mockImplementation(
            () =>
                new Response(JSON.stringify({ temperature: 1 }), {
                    headers: { 'Content-Type': 'application/json' },
                    status: 200
                })
        )
        jest.spyOn(global, 'fetch').mockImplementation(fetchMock)
    })

    afterEach(() => {
        // Drops the cache entries' expiry timers, so Jest can exit
        stores.splice(0).forEach((store) => store.dispatch(API.util.resetApiState()))
        jest.useRealTimers()
        jest.restoreAllMocks()
    })

    const subscribe = async (store: TestStore) => {
        const subscription = store.dispatch(API.endpoints.getCurrent.initiate())
        await subscription

        return { unsubscribe: subscription.unsubscribe }
    }

    it('reuses data that was fetched less than the stale limit ago when a query is mounted again', async () => {
        const store = createStore()

        const first = await subscribe(store)
        advance(REFETCH_STALE_AFTER_SECONDS - 1)
        const second = await subscribe(store)

        expect(fetchMock).toHaveBeenCalledTimes(1)

        first.unsubscribe()
        second.unsubscribe()
    })

    it('requests data again on mount when it is older than the stale limit (a page cached by the service worker)', async () => {
        const store = createStore()

        const first = await subscribe(store)
        advance(REFETCH_STALE_AFTER_SECONDS + 1)
        const second = await subscribe(store)

        expect(fetchMock).toHaveBeenCalledTimes(2)

        first.unsubscribe()
        second.unsubscribe()
    })

    it('refetches on focus only when the data is stale', async () => {
        const store = createStore()
        const subscription = await subscribe(store)

        store.dispatch(API.internalActions.onFocus())
        await Promise.all(store.dispatch(API.util.getRunningQueriesThunk()))
        expect(fetchMock).toHaveBeenCalledTimes(1)

        advance(REFETCH_STALE_AFTER_SECONDS + 1)
        store.dispatch(API.internalActions.onFocus())
        await Promise.all(store.dispatch(API.util.getRunningQueriesThunk()))
        expect(fetchMock).toHaveBeenCalledTimes(2)

        subscription.unsubscribe()
    })
})
