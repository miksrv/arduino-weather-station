# CHANGELOG

## 3.10.4

### Patch Changes

- A page served from the service worker cache (site down, API up) refetches its data from the API on load instead of showing the cached server state until the first polling tick; stale data is also refetched on tab focus and reconnect
- The service worker treats a 5xx from the site as a failed network and serves the cached page
- The app bar computes the reading age after mount, so a cached page hydrates without a mismatch
- API: removed the default 2-day `Expires` from `.htaccess`, which added a second `Cache-Control: max-age=172800` to every response (including `/current/text`)
- API: JSON and CSV responses are gzip-compressed; dropped `Vary: User-Agent`
- API: conditional requests still get 304 when Apache appends `-gzip` to the ETag of a compressed response
- API: history/heatmap grouping uses fixed interval lengths (no off-by-one-second buckets); history and heatmap DB errors return a JSON 500
- API: tiny sensor values (e.g. UV 1e-5) no longer reject the whole station reading; failed hourly/daily average saves are logged
- API: `/anomaly/history` rejects seasons in the future
- Client dependencies updated (Next.js 16.5.1, Redux Toolkit 2.16, i18next 27, react-i18next 18, next-i18next 16.5.3, jest-dom 8, Sass 1.109, typescript-eslint 8.75); server dependencies updated (CodeIgniter 4.7.7)
- Removed dead client code: unused `update.ts`, `tools/localstorage.ts`, `ui/comparison-icon`, unused weather/forecast helpers, commented-out code, 12 unused i18n keys
- Client: shared `preparePage()` for the pages' `getServerSideProps` start and `getChartTooltipRow()` for the repeated chart tooltip row
- Removed dead server code (`Config\WeatherConditions`, `AnomalyLogModel::getOpenByType()`, CodeIgniter example tests)
- Server: shared `StationTime` (station time zone, cache TTL tiers), `DateRangeValidator` (start/end date checks) and `to_raw_array()` helpers replace copies in controllers, models and commands
- History pages with a date range are indexable again (they only point their canonical at `/history`, no more `noindex` next to it)
- Climate, precipitation and anomaly pages prefetch the current reading on the server, so the app bar is filled in the first HTML

## 3.10.3

### Patch Changes

- Client dependencies updated within their major versions (Redux Toolkit 2.15, next-i18next 16.5.2, echarts-for-react 3.1, simple-react-ui-kit 2.2.1, typescript-eslint 8.74, eslint-plugin-jest 29.17.1) and transitive packages refreshed
- Unused `React` imports removed from pages and tests (reported by the updated typescript-eslint, JSX uses the automatic runtime)
- The footer takes the app version from a build-time constant instead of importing `package.json`, which shipped the whole file in the client chunks

## 3.10.2

### Patch Changes

- Client dependencies updated within their major versions (Next.js 16.4.6, Redux Toolkit 2.14, Sass 1.108, Prettier 3.10, typescript-eslint 8.72.2) and transitive packages refreshed
- Server dependencies updated (CodeIgniter 4.7.6, PHPUnit 11.5.58)
- The API requires PHP 8.4: CI, deploy and the composer platform moved from PHP 8.2

## 3.10.1

### Patch Changes

- The anomaly calendar is built from the station's date: in a browser in another time zone the page no longer fails to hydrate
- The flood-risk factor bars take the level's colour from the theme instead of a fixed fallback
- The anomaly page shows a rebuilt or newly detected anomaly log right away instead of after its 15-minute cache
- Station firmware converts anemometer pulses with the calibration of the station's own anemometer (0.25 m/s per Hz: 2 magnets, 2 revolutions per second at 1 m/s) instead of a generic 0.667, which read the wind about 2.7 times too high
- Outdated documentation updated: finished items removed from the roadmaps and feature specs, docs and agent notes brought in line with the code

## 3.10.0

### Minor Changes

- New look: warm neutral dark and light themes with higher-contrast text, a terracotta accent, semibold card titles, firmer numbers and a monospace navigation menu
- The "data may be outdated" warning moved from every page into the header; the status dot turns yellow when the data may be outdated and red after an hour without readings
- The anomaly history shows the last month: the period in words, the duration in days and each anomaly's measure with its unit or deviation from normal, instead of a bare "peak value"
- Sensor cards are more compact, show the 24-hour max, min and mean side by side and draw each chart in the colour of its quantity
- The heat map shows its colour scale next to the title and the period in words
- New weather source: the routine METAR report of the nearest airport (Orenburg, UWOO), an actual observation of cloud cover, rain, snow, fog and thunderstorms rather than a model forecast
- The airport report counts as one more independent source when the observatory feed confirms rain and cloud cover
- Daily precipitation is now the day's total instead of an hourly mean: yearly totals, heavy-rain days, fire-risk and snowpack calculations were about 24 times too low
- The precipitation calendar shows the same daily totals as the climate page; a single wet source among dry ones no longer makes a whole hour wet
- Wind direction is averaged as a vector: north winds around 350° and 10° no longer average to south
- Rain, snow and thunderstorms are no longer hidden behind "overcast" when sources disagree about the weather
- Hourly precipitation and cloud cover weigh every source equally, however often it reports, and late reports of the previous hour are included
- New `system:rebuildAverages` command recalculates all stored hourly and daily averages
- Weather station firmware sends wind speed in m/s and wind direction in degrees (it sent raw anemometer pulses and a sector number) and marks its payload with a version; the server stores the station's wind only from that firmware, so the old one can no longer report pulses as strong wind. A calm reading or a night UV reading no longer makes the server drop the whole measurement, and a single invalid value is skipped instead of the whole reading
- OpenWeatherMap forecast precipitation was always empty and is now taken into account
- Open-Meteo current precipitation covered only the last 15 minutes and is now the last hour, like the other sources
- Visibility below 1 km (fog) from WeatherAPI and VisualCrossing was stored as 0 m
- WeatherAPI drizzle is no longer shown as freezing rain; several other weather conditions are mapped more precisely, and VisualCrossing conditions take intensity and all reported phenomena into account
- Missing values from WeatherAPI and VisualCrossing are no longer stored as zeros, and calm wind is no longer stored as missing
- The observatory cloud cover no longer moves halfway towards an outlier when only two sources report
- Pressure, humidity, cloud cover and visibility are rounded instead of cut off
- Anomalies are detected for the last complete day instead of the first hours of the current one; episodes no longer last one extra day or appear several times, and rebuilding the anomaly history with `--force` no longer duplicates it
- Extreme UV, pressure collapse, freezing rain, drought and heat wave / cold snap detection fixed; the snowpack comparison is neutral outside the winter season
- Precipitation statistics no longer count days without data as dry, and use one threshold for rainy days and streaks
- The event feed no longer reports differences between weather sources as weather changes, and reports each rain spell once with its total
- History shows whole local days, and today's heatmap is available right after local midnight
- Cached history, heatmap and precipitation data is refreshed after the averages are rebuilt, and recent data is refreshed within minutes
- The observatory feed returns an error instead of a fresh-looking timestamp when there is no data at all
- The forecast cards on the home page fill the row, six to a row, instead of leaving an empty slot

### Patch Changes

- The history and heat map date pickers show their preset ("Последние сутки", "Последние полгода") instead of plain dates when the browser is in another time zone than the station, and a picked preset no longer misses the station's last day (simple-react-ui-kit 2.2.0)
- The pressure chart axis no longer repeats the same label, and the day's max and min are rounded to one decimal
- The flood-risk level uses the same status badge as the header warning
- The language switch is a pair of plain links next to the copyright, and the footer no longer shows the build date
- The day-details tiles on the forecast page sit at the bottom of the card, the heat map's daily-range caption fits on one line, and the home forecast cards no longer fade at the edges
- UI deploy ships the i18n config with the standalone build, fails when the image optimizer cannot load sharp instead of silently serving unoptimized images, and can be started by hand

## 3.9.2

### Patch Changes

- The plain-text weather feed for the observatory reports rain, cloud cover, wind, gusts and the precipitation forecast only when they are confirmed by at least two weather sources (wind also by the station's own sensor), so a single faulty reading no longer closes the roof
- The precipitation forecast in the feed also covers the current hour and ignores drizzle below 0.1 mm
- The feed is never cached and no longer contains empty values that the observatory software misread
- Fixed wind gusts from WeatherAPI being reported about 40% too low
- Fixed forecasts of different weather services overwriting each other: the forecast now really averages all services
- Lower memory and disk use of the web server

## 3.9.1

### Patch Changes

- Optimized page and image delivery: pages load faster, no broken pages after a release

## 3.9.0

### Minor Changes

- Redesigned interface: calmer light and dark themes, new fonts, flat cards, a wider layout, a sticky header, and restyled widgets, menu and charts
- Every page starts with a title and a short description
- New forecast page: today at a glance with a one-sentence summary, day details, a 48-hour chart of temperature, precipitation and wind, and the week ahead with temperature ranges
- Daily forecast shows the day's low and high, total precipitation, strongest gusts and a condition that follows rain and snow
- Heatmap page: period summary with extremes and totals, the typical day by hour and the distribution of values
- The site installs as an app on phones and computers: new logo and icons, quick links to the forecast, sensors and archive, and the last loaded data stays available offline
- Pages open faster and show the data right away instead of loading placeholders
- Better visibility in search engines in both languages

### Patch Changes

- Better contrast and accessibility: readable colours in the light theme, zoom is allowed, keyboard and screen reader support, reduced motion is respected
- Performance optimizations and bug fixes

## 3.8.0

### Minor Changes

- Upgrade `simple-react-ui-kit` to 2.0 and switch to its `theme.css` design tokens; replace `light.css`/`dark.css` with a small project override file
- Use one flat 4px radius for all elements and kit radius tokens in widget styles
- Fix clipped borders on forecast cards and their loading skeletons
- Improve sidebar menu hover, active and focus states
- Update client and server dependencies

## 3.7.7

### Patch Changes

- Add a system events feed (`GET /events`, `EventFeedBuilder`) that surfaces significant sensor changes, wind gusts, precipitation runs, anomaly start/end entries, and a `system_status` freshness flag derived from the latest `raw_weather_data` row; expose it on `/sensors` via a new `widget-event-log` widget, with full PHPUnit and Jest coverage
- Fix `Current::getCurrentWeather` throwing an unhandled 500 when the latest sensor reading is older than 30 minutes (`array_merge()` receiving `null` from `RawWeatherDataModel::getRecentAverages()`); add `lastUpdated`/`isStale` fields to the `/current` response so the frontend can flag stale sensor data instead of silently rendering it as current
- Revamp the `/sensors` dashboard layout with new dedicated widgets — `widget-sensor-stat`, `widget-sensor-uv` (with UV scale), `widget-sensor-wind` (with compass), `widget-wind-rose`, `widget-precip`, and `widget-charts-panel` — built on new reusable building blocks (`WidgetCard`, `WidgetTile`, `StatBlock`, `SparklineChart`) and ECharts theme color utilities
- Add an Open-Meteo weather provider alongside OpenWeatherMap/WeatherAPI/VisualCrossing, including air quality fields (new migration plus entity/model support) and a shared `WeatherProviderInterface`/`AbstractWeatherAPILibrary` base now used uniformly by the `GetCurrentWeather`/`GetForecastWeather` commands
- Fix broken hook import paths after moving shared hooks (`useClientOnly`, `useLocalStorage`) from `client/tools` to `client/hooks`, affecting `AppBar` and `LanguageSwitcher`
- Fix null-safety issues in `widget-flood-risk`, `widget-heatmap`, and `WidgetSummary` utilities
- Bump frontend i18n/lint dependencies; rename server env template (`.env.production` → `env`) and update setup docs

## 3.7.6

### Patch Changes

- Handle history date params and locale redirect UX
- Update deps and harden API error handling

## 3.7.5

### Patch Changes

- Migrate all component `useTranslation` imports from `next-i18next` to `next-i18next/pages` following the next-i18next v16 breaking change; update all Jest mocks to the new module path across all affected components and tests
- Migrate SEO integration from `NextSeo`/`DefaultSeo` components to `generateNextSeo`/`generateDefaultSeo` functions from `next-seo/pages` wrapped in `<Head>` (next-seo v7 API) across all pages; preserve existing title, description, canonical, openGraph, and twitter metadata
- Replace `ColumnProps` with `TableColumnProps` after simple-react-ui-kit API rename in `WidgetAnomalyHistory`, `WidgetForecastTable`, and `ComparisonTable` components
- Set `rootDir` and `ignoreDeprecations: "6.0"` in Jest TypeScript config to fix source resolution and suppress TypeScript 6 deprecation diagnostics during test runs
- Refactor all backend controllers (Anomaly, Climate, Current, Forecast, Heatmap, History, Precipitation, Sensors) to use constructor dependency injection, explicit `$format = 'json'`, unified error handling and logging, consistent caching keys and TTL logic, and stricter input validation
- Standardize model definitions across all models (AnomalyLogModel, ClimateModel, DailyAveragesModel, ForecastWeatherDataModel, HourlyAveragesModel, PrecipitationModel, RawWeatherDataModel): add explicit model properties, timestamps config, validation rules/messages, stricter type hints, and remove legacy `$casts` arrays
- Refactor `WeatherData` into a read-only DTO with snake_case/camelCase key normalization; add nullable casts, `$dates` arrays, and `datamap` entries to `WeatherDataEntity` and `WeatherForecastEntity` for correct NULL handling and DB column mapping
- Add PHPUnit tests for `AnomalyController`, `ClimateController`, and `PrecipitationController` covering parameter validation, happy/exception paths, cache-hit behavior, and private helper coverage via reflection; expand `AnomalyLogModel` tests with additional edge cases for `closeAnomaly`, `getOpenByType`, `getHistory`, and `getCalendarData`
- Increase CI/CD API deploy job timeout to 25 minutes to prevent premature termination of long-running deployments
- Bump client dependencies: `next` 16.2.2 → 16.2.3, `react`/`react-dom` 19.2.4 → 19.2.5, `prettier` 3.8.1 → 3.8.2, `@typescript-eslint/*` 8.58.0 → 8.58.1, `eslint-plugin-jest` 29.15.1 → 29.15.2, `next-i18next` → v16, `next-seo` → v7; revert `simple-react-ui-kit` to previous version

## 3.7.4

### Patch Changes

- Fix `WeatherIcon` to return `/icons/unknown.svg` fallback when `weatherId` is `undefined`, `null`, or not present in the icon mapping; add `unknown.svg` placeholder asset
- Fix `WidgetSensor` min/max block to always render — show em-dash (`—`) for missing values instead of hiding the block; replace hardcoded `'??'` fallback with `t('no-data')` i18n key
- Fix `WidgetSummary` badges showing `undefined` when weather fields are absent; add `?? t('no-data')` fallback for wind, precipitation, humidity, and pressure
- Fix `findMinValue` / `findMaxValue` returning `Infinity` / `-Infinity` for empty or all-undefined arrays — now return `undefined` instead
- Replace `any` types in ECharts tooltip formatters with `TopLevelFormatterParams` and `CallbackDataParams` across 7 components (`widget-chart`, `widget-meteogram`, `widget-climate`, `widget-heatmap`, `widget-precip-chart`, `widget-anomaly-bars`, `widget-monthly-normals`); remove all `eslint-disable` suppression comments
- Add `isMinMaxEmpty()` helper to `tools/weather.ts` to detect empty `MinMaxResult` objects
- Add `no-data` translation key (`"—"`) to both `en/common.json` and `ru/common.json`
- Overhaul caching policy across `Heatmap`, `History`, and `Precipitation` controllers: introduce unified cache constants (`CACHE_TTL_RECENT`, `CACHE_TTL_HISTORICAL`, `CACHE_MIN_RANGE_HOURS`, `CACHE_RECENT_DAYS_THRESHOLD`); disable cache for ranges ≤ 48 h, use 1-hour TTL for recent data (≤ 7 days), and cache historical data indefinitely
- Add `GET /` root endpoint returning API version and status information
- Localize month labels in calendar widgets using `i18n.language` instead of hardcoded strings; remove obsolete `month-short` entries from `en` and `ru` locales
- Replace `dangerouslySetInnerHTML` Yandex.Metrika injection with `next/Script` using `strategy="afterInteractive"` for safer SSR-compatible analytics loading
- Switch `WidgetSensor` min/max history window from 12 h to 24 h; remove obsolete `fullWidth` layout wrappers from the anomaly page
- Fix locale initialisation race condition by using synchronous `getItem` and deferring i18n setup
- Improve DB error handling in CodeIgniter controllers; update CI4 lock file
- Bump client dependencies: `handlebars` 4.7.8 → 4.7.9, `picomatch` 2.3.1 → 2.3.2, `flatted` 3.3.3 → 3.4.2, `minimatch` 3.1.2 → 3.1.5, `tar` 7.4.3 → 7.5.7, `js-yaml` 3.14.1 → 3.14.2; general client dependency upgrade

## 3.7.3

### Patch Changes

- Add `GET /climate` REST endpoint with `Climate` controller and `ClimateModel`; computes annual temperature anomalies, per-year frost/hot-day counts, monthly normals, and baseline average temperature from `daily_averages` (from `START_YEAR = 2022`); response is cached for 24 hours
- Add `ClimateYearStat`, `ClimateMonthlyNormal`, and climate `Response` TypeScript interfaces; register `Climate` RTK Query tag and `useGetClimateQuery` endpoint in the API slice
- Refactor `climate` page to consume the new `GET /climate` endpoint for pre-aggregated stats; remove client-side `sessionStorage` caching, handle current-year end-date edge cases, and compute current-year monthly averages via `useMemo`
- Add `WidgetWarmingStripes` component visualising annual temperature anomalies as colour bands with hover tooltip, min/max/avg legend, and `lerpColor` / `tempToColor` / `getContrastColor` colour utilities
- Add `WidgetAnomalyBars` component rendering annual temperature anomaly bars with an ECharts trend-line overlay; add `linearRegression` least-squares utility (results rounded to 2 decimal places)
- Add `WidgetMonthlyNormals` component displaying the historical monthly temperature distribution (min/max/avg range) with a current-year overlay and i18n month labels
- Add PHPUnit tests for `ClimateModel` verifying frost/hot-day counts, anomaly sign, monthly-normals array length, and total-precipitation preservation
- Add unit tests for `WidgetWarmingStripes`, `WidgetAnomalyBars`, and `WidgetMonthlyNormals` components and their utility functions
- Expand frontend unit test suite with 26 new tests across 12 components covering dark/light theme branches, all heatmap sensor types, all `WidgetForecastTable` column presets, and loading skeleton states; fix 2 failing colour-constant assertions in `widget-warming-stripes`; statement coverage increases from 84.15% to 84.9%
- Update `README.md` with a Climate Dashboard feature section

## 3.7.2

### Patch Changes

- Add SEO patterns and update per-page `NextSeo` configuration across all pages
- Bump client dependencies
- Enable Content Security Policy with restrictive defaults (`default-src 'none'`, no inline scripts or styles) via `ContentSecurityPolicy` config
- Disable `DBDebug` in production database config to prevent SQL details from leaking in error responses
- Enable `secureheaders` after-filter to add `X-Content-Type-Options`, `X-Frame-Options`, `Strict-Transport-Security`, and `Referrer-Policy` headers to all API responses
- Add `ThrottleFilter` to rate-limit `POST /sensors` to one request per 30 seconds per IP; return HTTP 429 on excess requests
- Add `ALLOWED_INTERVALS` allowlist to `RawWeatherDataModel`, `HourlyAveragesModel`, and `DailyAveragesModel`; `getWeatherHistoryGrouped()` now throws `InvalidArgumentException` for unrecognised interval strings
- Add numeric range validation rules for sensor fields in `RawWeatherDataModel` (temperature, humidity, pressure, UV index, wind, precipitation, clouds, visibility, and more)
- Enforce a 366-day maximum date range on `GET /history` and `GET /heatmap`; return HTTP 422 when the range is exceeded
- Restore future end-date guard in `History` controller; allow dates up to end of tomorrow to account for timezone differences
- Replace raw exception messages in `Sensors` controller with a generic `Internal server error` response; log full exception details server-side only
- Register common sensitive key names (`password`, `token`, `api_key`, `key`, `mac`, etc.) in `Exceptions::$sensitiveDataInTrace` to prevent secrets from appearing in debug stack traces
- Remove unused `firebase/php-jwt` production dependency
- Update `server/.env.production` to use local database host (`127.0.0.1`) and remove obsolete `server/env` example file from the repository
- Add security audit roadmaps for server and client directories
- Add unit tests covering sensor throttling, sensor field range validation, group-interval allowlists, future end-date rejection, and 366-day range limits

## 3.7.1

### Patch Changes

- Add `WidgetForecastCards` component to the main page: horizontally scrollable daily and hourly forecast card rows with weather icons, temperature, clouds, wind, and precipitation; highlights today and the current hour
- Add reusable `Carousel` UI primitive (`ui/carousel/`) using Embla Carousel with optional auto-scroll and previous/next navigation controls
- Move `WidgetForecastTable` (hourly and daily) from the main page to the `/forecast` page
- Fix language switching: resolve router/i18n race condition by making `useLocalStorage` write synchronously and navigating via constructed URL instead of calling `i18n.changeLanguage`
- Fix `appWithTranslation` not receiving the i18n config, causing locale initialization failures in SSR
- Standardise `serverSideTranslations` calls across all pages to explicitly pass `['common']` namespace
- Add HTTP request timeouts (30 s) to OpenWeatherMap, WeatherAPI, and VisualCrossing API clients
- Add response caching to `Anomaly`, `Heatmap`, `History`, and `Precipitation` controllers with short/long TTL constants and cache-key logic
- Fix `GetForecastWeather` CLI command: use `->format('Y-m-d H:i:s')` for datetime and simplify insert/update arrays
- Replace manual `className` string concatenation with `cn()` from `simple-react-ui-kit` across `AppBar`, `LanguageSwitcher`, `WidgetAnomalyCalendar`, `WidgetAnomalyCard`, `WidgetFloodRisk`, and `WidgetParameterZScore`
- Remove unused Sass classes (`.noAnimation`, `.menubar`, `.historyTable`, `.chartLabel`, `.cardTempLow`) and unused translation key `max-daily-rain`
- Add unit tests for `WidgetForecastCards`, `Carousel`, `CarouselButtons`, `usePrevNextButtons`, `Heatmap` controller caching, and `History` controller caching

## 3.7.0

### Minor Changes

- Add Precipitation Calendar feature: full-stack implementation with PHP controller, two-level aggregation model, RTK Query endpoint, calendar grid, stat cards, streak cards, and monthly bar chart
- Add CLI weather commands (`system:getCurrentWeather`, `system:getForecastWeather`, `system:sendNarodmonData`); remove `System.php` controller
- Add skeleton loading states to anomaly page widgets
- Add active anomaly cards to homepage before forecast table, with full-width layout
- Localize month labels in `WidgetPrecipCalendar`, `WidgetAnomalyCalendar`, and `WidgetPrecipChart` using `i18n.language`
- Add precipitation calendar tooltip matching anomaly calendar pattern
- Fix daily precipitation totals computed from hourly averages to eliminate multi-source inflation
- Fix dry streak calculation by expanding sparse precipitation data into a full calendar before streak detection
- Add `forecast_time` column to forecast inserts; remove redundant type cast
- Rename generic `Props` interfaces to component-specific names across widgets
- Add widget unit tests for maximum frontend code coverage

## 3.6.0

### Minor Changes

- Implemented Meteorological Anomaly Feature, including API endpoint and UI components.
- Add PHPUnit test suite and API Checks CI workflow
- Fix PHPUnit CI failure and integrate PHP coverage into SonarCloud
- Fix PHPUnit warning: no code coverage driver in api-checks workflow
- Updated PHP Packages
- Add UI unit tests for maximum frontend code coverage
- Fixed UI Prettier issues
- Add WidgetAnomalyCalendar component and tests
- Add anomaly API, types and menu badge
- Add anomaly detection CLI, controller, migration
- Add anomaly detection, snowpack & logging
- Add unit tests for anomaly detection and models
- Add feature requirements and agent-memory docs
- Add Snowpack chart widget and tests
- Add WidgetParameterZScore component and tests
- Add flood-risk widget, utils, styles & tests
- Add WidgetAnomalyHistory component and tests
- Add WidgetAnomalyCard, utils, styles, tests
- Refactor widgets; add FloodRisk and rename files
- Add Anomaly Monitor docs and update README
- Extract anomaly i18n helper and memoize chart
- Add widget unit tests and testing notes
- I18n sync, AppBar aria i18n and test fixes

## 3.5.2

### Path Changes

- Added a shared `getEChartBaseConfig` function and refactored chart configuration for improved maintainability.
- Updated UI unit tests and introduced new summary images for 3D models.
- Created a README for the models section and integrated project documentation with Claude.AI.
- Fixed multiple bugs, including locale redirects, duplicate year entries, unmounted component updates, React ref dependencies, call-stack overflow in Heatmap, and canonical URL issues.
- Improved value filtering and min/max calculations in weather utilities, with additional unit tests for edge cases.
- Enhanced i18n support by adding missing keys and replacing hardcoded strings with translations.
- Optimized React performance by memoizing arrays and configs, moving `dayjs.extend` calls to module level, and stabilizing dependency arrays.
- Added and expanded unit test coverage for weather utilities and date formatting functions.
- Introduced a loading progress indicator and sessionStorage caching for the climate page, improving user experience during sequential data fetches.
- Cleaned up ROADMAP tracking entries and removed duplicate or obsolete code.

## 3.5.1

### Patch Changes

-   Updated UI Dependencies
-   Replaced DatePicker UI component from UI Kit
-   Migrate from node `20` to `22`
-   Improved WidgetSensor - added new prop `size`
-   Added new Sensor - `visibility`
-   Updated Sensors page - added link for the Sensor Widget

## 3.5.0

### Minor Changes
-   Added new UI Page - `climate`
-   Updated UI Dependencies
-   Implemented some UI Unit tests
-   Fixed ESLinter and Prettier
-   Fixed collect coverage method for UI Jest
-   Update sonar-project.properties
-   Upgraded NextJS from `15` to `16`
-   Updated UI locales

## 3.4.11

### Path Changes
-   Updated UI Dependencies

## 3.4.10

### Path Changes
-   Updated UI Libraries
-   Fixed `thunderstorm` weather icons
-   Improved UI `Popout` component
-   Created `PeriodSelector` UI component

## 3.4.9

### Path Changes
-   Upgraded yarn version from `4.8.1` to `4.9.1`
-   Updated ESLint and Prettier config
-   Removed unused UI functions and types
-   Implemented UI useLocalStorage hook
-   Updated UI `light` and `dark` themes
-   Updated UI libraries and SimpleUIKit version
-   Refactoring UI code-style, fixed code by Prettier and ESLint
-   Refactoring UI API, added new ENV variable -> `NEXT_PUBLIC_STORAGE_KEY`
-   Updated README.md

## 3.4.8

### Path Changes
-   Fixed Calendar UI Component type
-   Updated UI Libraries
-   Updated README.md
-   Updated yarn version from `4.5.0` to `4.8.1`
-   Improved UI themes and website manifest

## 3.4.7

### Path Changes

-   Implemented getForecastWeatherData method for VisualCrossingAPILibrary
-   Fixed CI/CD API Deploy
-   Updated UI Libraries

## 3.4.6

### Path Changes

-   Fixed API NarodMonLibrary
-   Updated UI Libraries
-   Improved CI/CD API Deploy GitHub Action
-   Fixed API Kint Config
-   Changed Arduino firmware send data method
-   Implemented API Sensors Controller
-   Upgraded and added new one API Route
-   Add visualCrossingApi for API get Weather tasks
-   Added PHPDoc for WeatherData Entity
-   Updated Readme, added new params for Server .env

## 3.4.5

### Path Changes

-   Updated UI Libraries
-   Upgraded API Libraries
-   Removed unused API dependencies
-   Fixed API Locale
-   Implemented new API Library for narodmon.ru
-   Improved API RawWeatherDataModel (new function `getCurrentActualWeatherData`)
-   Added new API Endpoint: `CLI system/narodmon`
-   Written documentation (PHPDoc) for the API Classes
-   Added new parameters (for NarodMonLibrary) to the .env file

## 3.4.4

### Path Changes

-   Updated UI Libraries
-   Redesigned footer, added links

## 3.4.3

### Path Changes

-   Implemented Not Found Page

## 3.4.2

### Path Changes

-   Added Arduino code check
-   Fixed Arduino code for testing GYML8511 UV sensor
-   README documentation has been improved
-   Added Arduino BMP085 and PCF8574 libraries to the repository

## 3.4.1

### Path Changes

-   Fixed Jest config
-   Fixed types for UI setItem function
-   Added some UI Unit tests
-   Added descriptions (TSDoc) for UI helpers functions

## 3.4.0

### Minor Changes

-   Implemented new Meteogram Widget
-   Created new Forecast page
-   Refactoring WeatherIcon, added getWeatherIconUrl function
-   Refactoring WidgetChart and WidgetForecastTable
-   Columns for WidgetForecastTable are moved to the component, a set of columns is created
-   Created getSampledData UI function
-   Updated README, CHANGELOG and fixed styles
-   Updated UI libraries

## 3.3.4

### Path Changes

-   Updated UI libraries
-   Improved CSS themes
-   Changed sensors min and max values to last 12 hours
-   Optimized UI filterRecentData function

## 3.3.3

### Path Changes

-   Updated UI libraries
-   Fixed height of base component
-   Added memoization data for UI WeatherChart
-   Changed UI Tests names
-   Added UI function for interpolation charts data (invertData)
-   Improved SonarCloud configuration file
-   Fixed issues in the UI WidgetSummary and WindDirectionIcon components
-   Improved and fixed client config files
-   Added UI Unit tests for Footer and WindDirectionIcon components
-   Migrate to new version of Next.js (15)
-   Updated GitHub CI/CD Actions
-   Fixed code-style

## 3.3.2

### Path Changes

-   Updated UI libraries
-   Updated API dependencies
-   Added new API Endpoint: 'GET /current/text'
-   Added new API Method: getCurrentTextWeather

## 3.3.1

### Path Changes

-   Added animated weather icons
-   Created SECURITY.md
-   Updated UI libraries
-   Removed unused UI Container component
-   Removed unused UI Badge Component
-   Updated locales
-   Improved UI styles and themes
-   Improved UI components styles
-   Removed UI convertWindDirection function
-   Changed main screen image
-   Upgrade index page
-   Updated UI WeatherIcon, Chart, WidgetSummary and WindDirection
-   Updated README.md

## 3.3.0

### Minor Changes

-   Implemented new API Endpoint - Heatmap
-   Connect UI to new API endpoint
-   Implemented new UI Widget Heatmap Component
-   Added new UI page - Heatmap
-   Improved UI locales
-   Optimized and improved UI styles
-   Improved UI tools and utilities functions
-   Improved WidgetChart UI Component
-   Optimized UI pages
-   Improved README, fixed ESLint config
-   Improved Widgets, AppBar and Layouts components
-   Removed unused UI components and install Simple React UI Kit library
-   Added new UI ComparisonIcon Component
-   Added CI/CD release action
