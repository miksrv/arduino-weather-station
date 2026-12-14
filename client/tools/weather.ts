import dayjs from 'dayjs'

import { ApiModel } from '@/api'
import { getCurrentDate, getDate } from '@/tools/date'
import { round } from '@/tools/helpers'

/**
 * Represents the result of finding the minimum and maximum values.
 */
export interface MinMaxResult {
    /**
     * The minimum value and its corresponding date.
     */
    min?: {
        value: number
        date: string
    }
    /**
     * The maximum value and its corresponding date.
     */
    max?: {
        value: number
        date: string
    }
}

/**
 * Checks if MinMaxResult is empty (has no valid min/max values).
 *
 * @param result The MinMaxResult to check.
 * @returns true if the result has no min or max values.
 */
export const isMinMaxEmpty = (result?: MinMaxResult): boolean => {
    return !result || (result.min === undefined && result.max === undefined)
}

/**
 *
 * @param data Array<ApiModel.Weather>
 * @param parameter keyof ApiModel.Weather
 */
export const getMinMaxValues = (data?: ApiModel.Weather[], parameter?: keyof ApiModel.Weather): MinMaxResult => {
    if (!data?.length || !parameter) {
        return {}
    }

    const validItems = data.filter((item) => item[parameter] !== undefined && item[parameter] != null)

    if (!validItems.length) {
        return {}
    }

    let minValue = validItems[0][parameter] as number
    let minDate = validItems[0].date
    let maxValue = validItems[0][parameter] as number
    let maxDate = validItems[0].date

    validItems.forEach((item) => {
        const value = item[parameter] as number
        const date = item.date

        if (value < minValue) {
            minValue = value
            minDate = date
        }

        if (value > maxValue) {
            maxValue = value
            maxDate = date
        }
    })

    return {
        min: {
            value: minValue,
            date: minDate ?? ''
        },
        max: {
            value: maxValue,
            date: maxDate ?? ''
        }
    }
}

/**
 * Represents the change of a sensor value over a recent time window.
 */
export interface RecentDeltaResult {
    /**
     * Difference between the latest value and the reference value (latest - reference).
     */
    value: number
    /**
     * Direction of the change.
     */
    direction: 'up' | 'down' | 'flat'
}

/**
 * Compares the latest reading of a sensor against its reading closest to *hours* ago,
 * e.g. "+0.6°C over the last hour".
 *
 * @param data Chronologically ordered weather data (oldest first).
 * @param parameter The sensor key to compare.
 * @param hours How many hours back the reference reading should be taken from.
 */
export const getRecentDelta = (
    data?: ApiModel.Weather[],
    parameter?: keyof ApiModel.Sensors,
    hours: number = 1
): RecentDeltaResult | undefined => {
    if (!data?.length || !parameter) {
        return undefined
    }

    const validItems = data.filter((item) => item[parameter] !== undefined && item[parameter] != null && item.date)

    if (validItems.length < 2) {
        return undefined
    }

    const latest = validItems[validItems.length - 1]
    const referenceTime = dayjs.utc(latest.date).subtract(hours, 'hours')

    const reference = validItems.reduce((closest, item) => {
        const diff = Math.abs(dayjs.utc(item.date).diff(referenceTime))
        const closestDiff = Math.abs(dayjs.utc(closest.date).diff(referenceTime))

        return diff < closestDiff ? item : closest
    })

    if (reference === latest) {
        return undefined
    }

    const latestValue = latest[parameter] as number
    const referenceValue = reference[parameter] as number
    const delta = round(latestValue - referenceValue, 1) ?? 0

    return {
        value: delta,
        direction: delta > 0 ? 'up' : delta < 0 ? 'down' : 'flat'
    }
}

/**
 * Averages a numeric sensor value over the most recent time window, e.g. average wind speed over the last 10 minutes.
 *
 * @param data Chronologically ordered weather data (oldest first).
 * @param parameter The sensor key to average.
 * @param minutes How many minutes back from the latest reading to include.
 */
export const getRecentAverage = (
    data?: ApiModel.Weather[],
    parameter?: keyof ApiModel.Sensors,
    minutes: number = 10
): number | undefined => {
    if (!data?.length || !parameter) {
        return undefined
    }

    const latest = data[data.length - 1]

    if (!latest?.date) {
        return undefined
    }

    const cutoff = dayjs.utc(latest.date).subtract(minutes, 'minutes')

    const values = data
        .filter((item) => item.date && dayjs.utc(item.date).isAfter(cutoff))
        .map((item) => item[parameter])
        .filter((value): value is number => value !== undefined && value != null)

    if (!values.length) {
        return undefined
    }

    return round(values.reduce((sum, value) => sum + value, 0) / values.length, 1)
}

/**
 * Computes the circular mean of wind direction readings over the most recent time window.
 * A plain arithmetic mean is wrong for angles (e.g. averaging 350° and 10° should give 0°, not 180°),
 * so this averages the unit vectors instead.
 *
 * @param data Chronologically ordered weather data (oldest first).
 * @param minutes How many minutes back from the latest reading to include.
 */
export const getAverageWindDirection = (data?: ApiModel.Weather[], minutes: number = 10): number | undefined => {
    if (!data?.length) {
        return undefined
    }

    const latest = data[data.length - 1]

    if (!latest?.date) {
        return undefined
    }

    const cutoff = dayjs.utc(latest.date).subtract(minutes, 'minutes')

    const degrees = data
        .filter((item) => item.date && dayjs.utc(item.date).isAfter(cutoff))
        .map((item) => item.windDeg)
        .filter((value): value is number => value !== undefined && value != null)

    if (!degrees.length) {
        return undefined
    }

    const sinSum = degrees.reduce((sum, deg) => sum + Math.sin((deg * Math.PI) / 180), 0)
    const cosSum = degrees.reduce((sum, deg) => sum + Math.cos((deg * Math.PI) / 180), 0)
    const meanDegrees = (Math.atan2(sinSum, cosSum) * 180) / Math.PI

    return Math.round((meanDegrees + 360) % 360)
}

/**
 * Converts a wind direction in degrees to its 16-point compass abbreviation, e.g. 315 -> 'NW'.
 *
 * @param degrees Wind direction in degrees (0-360, where 0/360 is north).
 */
export const getWindDirectionLabel = (degrees?: number): string => {
    if (degrees === undefined || degrees == null) {
        return ''
    }

    const directions = [
        'N',
        'NNE',
        'NE',
        'ENE',
        'E',
        'ESE',
        'SE',
        'SSE',
        'S',
        'SSW',
        'SW',
        'WSW',
        'W',
        'WNW',
        'NW',
        'NNW'
    ]

    const index = Math.round((degrees % 360) / 22.5) % 16

    return directions[index]
}

/**
 * Converts a wind direction in degrees to the i18n key for its 16-point compass abbreviation,
 * e.g. 315 -> 'wind-direction-nw'. Used to translate the direction label without touching the
 * compass/wind-rose graphics, which keep the untranslated latin abbreviations.
 *
 * @param degrees Wind direction in degrees (0-360, where 0/360 is north).
 * @example getWindDirectionI18nKey(315) // 'wind-direction-nw'
 */
export const getWindDirectionI18nKey = (degrees?: number): string => {
    if (degrees === undefined || degrees == null) {
        return ''
    }

    return `wind-direction-${getWindDirectionLabel(degrees).toLowerCase()}`
}

type TranslateFn = (key: string) => string

/**
 * Formats a wind direction in degrees as a translated compass label with degrees,
 * e.g. 315 -> "NW (315°)" (or the localized equivalent). Shared by the wind sensor card and
 * the wind rose widget so the two never drift apart.
 *
 * @param t The translation function from useTranslation().
 * @param degrees Wind direction in degrees (0-360, where 0/360 is north).
 */
export const formatWindDirection = (t: TranslateFn, degrees?: number): string => {
    if (degrees === undefined || degrees == null) {
        return '—'
    }

    return `${t(getWindDirectionI18nKey(degrees))} (${Math.round(degrees)}°)`
}

export type UvCategory = 'low' | 'moderate' | 'high' | 'very-high' | 'extreme'

/**
 * Upper bound of each UV index category, in ascending order (Low, Moderate, High, Very High).
 * Anything above the last breakpoint is Extreme. Shared between {@link getUvCategory} and the
 * UV scale widget so the category thresholds and the gradient bar breakpoints never drift apart.
 */
export const UV_INDEX_BREAKPOINTS = [2, 5, 7, 10] as const

/** Nominal upper end of the UV scale bar, used to position the current-value marker. */
export const UV_INDEX_SCALE_MAX = 12

const UV_CATEGORIES: UvCategory[] = ['low', 'moderate', 'high', 'very-high', 'extreme']

/**
 * Classifies a UV index reading into its risk category (EPA UV Index scale).
 *
 * @param value The UV index reading.
 */
export const getUvCategory = (value?: number): UvCategory => {
    if (value === undefined || value == null) {
        return 'low'
    }

    const index = UV_INDEX_BREAKPOINTS.findIndex((breakpoint) => value <= breakpoint)

    return index === -1 ? 'extreme' : UV_CATEGORIES[index]
}

/**
 * Converts a UV index reading to a 0-100 position along the UV scale bar.
 *
 * @param value The UV index reading.
 */
export const getUvScalePercent = (value?: number): number => {
    if (value === undefined || value == null) {
        return 0
    }

    return Math.max(0, Math.min(100, (value / UV_INDEX_SCALE_MAX) * 100))
}

/**
 * Function to find the minimum value
 * @param weatherData
 * @param key
 * @returns The minimum value or undefined if no valid values exist
 */
export const findMinValue = (weatherData?: ApiModel.Weather[], key?: keyof ApiModel.Sensors): number | undefined => {
    const values = weatherData
        ?.map((data) => data[key ?? 'temperature'])
        ?.filter((value): value is number => value !== undefined)

    if (!values || values.length === 0) {
        return undefined
    }

    return Math.min(...values)
}

/**
 * Inverts the values of the specified sensor data key within the weather data array to ensure all values are positive.
 * If there are negative values, it calculates the minimum value and adds its absolute value to each data point for that key.
 *
 * @param {ApiModel.Weather[]} weatherData - The array of weather data points, each containing various sensor readings.
 * @param {keyof ApiModel.Sensors} key - The key representing the specific sensor data to invert.
 * @returns {ApiModel.Weather[]} - The transformed array with all specified sensor values adjusted to be non-negative, preserving original structure.
 */
export const invertData = (weatherData: ApiModel.Weather[] = [], key?: keyof ApiModel.Sensors): ApiModel.Weather[] => {
    if (!key) {
        return weatherData
    }

    const values = weatherData.map((data) => data[key]).filter((value): value is number => value !== undefined)

    const minValue = Math.min(...values)
    const offset = minValue < 0 ? Math.abs(minValue) : 0

    return weatherData.map((data) => ({
        ...data,
        [key]: data[key] ? data[key] + offset : undefined
    }))
}

/**
 * The mean of a quantity over the readings that have it, to one decimal.
 * @returns The mean, or undefined when no reading has the value
 */
export const getMeanValue = (weatherData?: ApiModel.Weather[], key?: keyof ApiModel.Sensors): number | undefined => {
    const values =
        weatherData
            ?.map((data) => (key ? data[key] : undefined))
            .filter((value): value is number => typeof value === 'number' && Number.isFinite(value)) ?? []

    return values.length ? round(values.reduce((sum, value) => sum + value, 0) / values.length, 1) : undefined
}

/**
 * Function to find the maximum value
 * @param weatherData
 * @param key
 * @returns The maximum value or undefined if no valid values exist
 */
export const findMaxValue = (weatherData?: ApiModel.Weather[], key?: keyof ApiModel.Sensors): number | undefined => {
    const values = weatherData
        ?.map((data) => data[key ?? 'temperature'])
        ?.filter((value): value is number => value !== undefined)

    if (!values || values.length === 0) {
        return undefined
    }

    return Math.max(...values)
}

/**
 * Converts pressure from hectopascals (hPa) to millimeters of mercury (mmHg).
 * @param hPa Pressure in hectopascals (hPa).
 * @returns Pressure in millimeters of mercury (mmHg), or undefined when hPa is missing (undefined, null,
 * or an empty string). Note this does not treat `0` as missing — 0 hPa is not a physically valid reading,
 * but it is still a defined value and is converted normally rather than being coerced to "missing".
 */
export const convertHpaToMmHg = (hPa?: number | string): number | undefined => {
    if (hPa === undefined || hPa == null || hPa === '') {
        return undefined
    }

    const mmHg = Number(hPa) * (760 / 1013.25)
    return round(parseFloat(mmHg.toFixed(2)), 1) ?? mmHg
}

/**
 * Saturation vapor pressure at a given air temperature, via the Magnus formula.
 *
 * @param temperature Air temperature in °C.
 * @returns Saturation vapor pressure in hPa.
 */
const getSaturationVaporPressure = (temperature: number): number =>
    6.112 * Math.exp((17.62 * temperature) / (243.12 + temperature))

/**
 * Computes absolute humidity — the mass of water vapor per volume of air — from air
 * temperature and relative humidity.
 *
 * @param temperature Air temperature in °C.
 * @param relativeHumidity Relative humidity in % (0-100).
 * @returns Absolute humidity in g/m³, or undefined if either input is missing.
 */
export const getAbsoluteHumidity = (temperature?: number, relativeHumidity?: number): number | undefined => {
    if (
        temperature === undefined ||
        temperature == null ||
        relativeHumidity === undefined ||
        relativeHumidity == null
    ) {
        return undefined
    }

    const actualVaporPressure = getSaturationVaporPressure(temperature) * (relativeHumidity / 100)

    return round((216.7 * actualVaporPressure) / (273.15 + temperature), 1)
}

/** Specific gas constant for dry air, in J/(kg·K). */
const DRY_AIR_GAS_CONSTANT = 287.05

/** Specific gas constant for water vapor, in J/(kg·K). */
const WATER_VAPOR_GAS_CONSTANT = 461.495

/**
 * Computes air density from temperature, pressure, and relative humidity, accounting for the
 * fact that water vapor is less dense than dry air.
 *
 * @param temperature Air temperature in °C.
 * @param pressure Station pressure in hPa.
 * @param relativeHumidity Relative humidity in % (0-100).
 * @returns Air density in kg/m³, or undefined if any input is missing.
 */
export const getAirDensity = (
    temperature?: number,
    pressure?: number,
    relativeHumidity?: number
): number | undefined => {
    if (
        temperature === undefined ||
        temperature == null ||
        pressure === undefined ||
        pressure == null ||
        relativeHumidity === undefined ||
        relativeHumidity == null
    ) {
        return undefined
    }

    const temperatureKelvin = temperature + 273.15
    const vaporPressurePa = getSaturationVaporPressure(temperature) * (relativeHumidity / 100) * 100
    const dryAirPressurePa = pressure * 100 - vaporPressurePa

    const density =
        dryAirPressurePa / (DRY_AIR_GAS_CONSTANT * temperatureKelvin) +
        vaporPressurePa / (WATER_VAPOR_GAS_CONSTANT * temperatureKelvin)

    return round(density, 3)
}

/** Standard sea-level pressure (ISA), in hPa. */
const STANDARD_SEA_LEVEL_PRESSURE = 1013.25

/**
 * Converts station pressure to pressure altitude — the altitude at which the given pressure
 * would occur in the International Standard Atmosphere, independent of actual temperature.
 *
 * @param pressure Station pressure in hPa.
 * @returns Pressure altitude in meters, or undefined if pressure is missing.
 */
export const getPressureAltitude = (pressure?: number): number | undefined => {
    if (pressure === undefined || pressure == null) {
        return undefined
    }

    return round(44330 * (1 - Math.pow(pressure / STANDARD_SEA_LEVEL_PRESSURE, 1 / 5.255)), 0)
}

/**
 * Get maximus of *hours* data
 * @param data
 * @param hours
 */
export const filterRecentData = (data?: ApiModel.Weather[], hours: number = 24): ApiModel.Weather[] | [] => {
    const now = dayjs.utc()
    const hoursAgo = now.subtract(hours, 'hours')

    return data?.filter((item) => dayjs.utc(item.date).isAfter(hoursAgo)) || []
}

/**
 * Filters weather data down to readings from the current local calendar day (since local midnight).
 *
 * @param data Weather data to filter.
 */
export const filterToday = (data?: ApiModel.Weather[]): ApiModel.Weather[] =>
    (data ?? []).filter((item) => item.date && getDate(item.date).isSame(getCurrentDate(), 'day'))

/**
 * Sums precipitation readings over the given data — each reading is a per-interval amount
 * (not a running total), so summing gives the total precipitation across the window.
 *
 * @param data Weather data to sum.
 */
export const sumPrecipitation = (data?: ApiModel.Weather[]): number =>
    round(
        (data ?? []).reduce((sum, item) => sum + (item.precipitation ?? 0), 0),
        1
    ) ?? 0
