import { render, screen } from '@testing-library/react'

import AppBar from './AppBar'

import '@testing-library/jest-dom'

jest.mock('@/tools/constants', () => ({
    POLLING_INTERVAL_CURRENT: 600000
}))

jest.mock('@/api', () => ({
    API: {
        useGetCurrentQuery: jest.fn()
    }
}))

jest.mock('@/hooks/useClientOnly', () => jest.fn())
jest.mock('next-themes', () => ({
    useTheme: jest.fn()
}))
jest.mock('next-i18next/pages', () => ({
    useTranslation: () => ({ t: (key: string) => key })
}))
jest.mock('@/ui/theme-switcher', () => () => <div data-testid='theme-switcher' />)
jest.mock('@/tools/date', () => ({
    formatDate: jest.fn(() => '1 January 2024, 12:00'),
    timeAgo: jest.fn(() => '5 minutes ago')
}))
jest.mock('@/tools/helpers', () => ({
    getStationStatus: jest.fn((isStale?: boolean) => (isStale ? 'stale' : 'online'))
}))

// eslint-disable-next-line @typescript-eslint/no-require-imports
const useGetCurrentQuery = require('@/api').API.useGetCurrentQuery
// eslint-disable-next-line @typescript-eslint/no-require-imports
const useClientOnly = require('@/hooks/useClientOnly')
// eslint-disable-next-line @typescript-eslint/no-require-imports
const { useTheme } = require('next-themes')

describe('AppBar', () => {
    beforeEach(() => {
        useTheme.mockReturnValue({ theme: 'light', resolvedTheme: 'light', setTheme: jest.fn() })
        useClientOnly.mockReturnValue(false)
        useGetCurrentQuery.mockReturnValue({ data: undefined, isLoading: false })
    })

    it('renders the hamburger button', () => {
        render(<AppBar />)
        expect(screen.getByLabelText('toggle-sidebar')).toBeInTheDocument()
    })

    it('calls onMenuClick when hamburger is clicked', () => {
        const onMenuClick = jest.fn()
        render(<AppBar onMenuClick={onMenuClick} />)
        screen.getByLabelText('toggle-sidebar').click()
        expect(onMenuClick).toHaveBeenCalled()
    })

    it('shows loading spinner when isLoading is true', () => {
        useGetCurrentQuery.mockReturnValue({ data: undefined, isLoading: true })
        render(<AppBar />)
        expect(screen.getByText('please-wait-loading')).toBeInTheDocument()
    })

    it('shows formatted date when data is available', () => {
        useGetCurrentQuery.mockReturnValue({
            data: { date: '2024-01-01T12:00:00Z' },
            isLoading: false
        })
        render(<AppBar />)
        expect(screen.getByText('1 January 2024, 12:00')).toBeInTheDocument()
    })

    it('shows timeAgo after mount only, so the server HTML hydrates without a clock-dependent text', () => {
        useGetCurrentQuery.mockReturnValue({
            data: { date: '2024-01-01T12:00:00Z' },
            isLoading: false
        })
        const { unmount } = render(<AppBar />)
        expect(screen.queryByText('5 minutes ago')).not.toBeInTheDocument()
        unmount()

        useClientOnly.mockReturnValue(true)
        render(<AppBar />)
        expect(screen.getByText('5 minutes ago')).toBeInTheDocument()
    })

    it('shows a pulsing green dot and no warning while the data is fresh', () => {
        useGetCurrentQuery.mockReturnValue({ data: { date: '2024-01-01T12:00:00Z', isStale: false }, isLoading: false })
        const { container } = render(<AppBar />)
        expect(container.querySelector('.dot')).toHaveClass('online')
        expect(screen.queryByRole('status')).not.toBeInTheDocument()
    })

    it('shows a yellow dot and the warning in the bar when the data may be outdated', () => {
        useGetCurrentQuery.mockReturnValue({ data: { date: '2024-01-01T12:00:00Z', isStale: true }, isLoading: false })
        const { container } = render(<AppBar />)
        expect(container.querySelector('.dot')).toHaveClass('stale')
        expect(screen.getByRole('status')).toHaveTextContent('stale-data-warning')
    })

    it('reads no answer at all as offline', () => {
        const { container } = render(<AppBar />)
        expect(container.querySelector('.dot')).toHaveClass('offline')
        expect(screen.getByRole('status')).toHaveClass('notice', 'red')
    })

    it('shows ThemeSwitcher only when isClient is true', () => {
        useClientOnly.mockReturnValue(true)
        render(<AppBar />)
        expect(screen.getByTestId('theme-switcher')).toBeInTheDocument()
    })

    it('hides ThemeSwitcher when isClient is false', () => {
        useClientOnly.mockReturnValue(false)
        render(<AppBar />)
        expect(screen.queryByTestId('theme-switcher')).not.toBeInTheDocument()
    })
})
