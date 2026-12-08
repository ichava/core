# Changelog

All notable changes to `ichava/core` follow [Keep a Changelog](https://keepachangelog.com/en/1.0.0/) and [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.1.1] - 2026-12-08

### Added

- **`icon-sets.json` offers Health Icons** (owner, 2026-11-26): `ichava/icon-sets-healthicons`, 2,128 icons in four variants (`outline`, `filled`, `outline-24px`, `filled-24px`), CC0-1.0 icons. The entry carries the six fields `IconSetCatalogService` requires, taken from the pack's `config.json`; `latest_version` is left for the nightly sync to fill once the pack has a tag. `docs/installation.md`'s pack table gains its row, which `InstallationPackTableTest` holds to the catalog.

### Changed

- **The bundled test set registers only where its fixtures are used.** `test.enabled` was a literal `true`, so a production site listed "Test Icons Collection" (4 icons) as a pack; ichava.com did on 2026-11-30. It is now `ICHAVA_TEST_ICONS_ENABLED`, defaulting to on only when `APP_ENV` is `local` or `testing`, the same rule as `components.test_icons`. A site that wants it in production sets `ICHAVA_TEST_ICONS_ENABLED=true`. Rows already seeded for it stay until `php artisan ichava::ichava-core.database unseed --package=ichava/test-icons`; `info doctor` reports them as orphaned until then.
- The README no longer shows a Packagist version badge. Packagist has no `ichava/core`, so the badge rendered as "invalid" and claimed an install path that does not exist; a line under the badges says installs come from the GitHub tags.

### Fixed

- **An unreadable icon table no longer reports "no orphaned rows".** `IconDiscoveryService::getOrphanedPackages()` returned `[]` on any database error, so `ichava::ichava-core.info status` and `doctor` and the browser's `/status` gave a clean bill of health for rows they could not read. It now returns `null`; `StatusData::$orphans` is `?array`, `info` prints "unavailable (icon rows could not be read)" and `doctor` warns. On the wire `orphans` stays a list and a new `orphansKnown` says whether it is real, so existing consumers keep working. A test drops the table and was seen failing on the old code first.
- **PHPStan knows db-tools' query macros.** `phpstan-bootstrap.php` registers them as the service provider does, so Larastan stops rejecting `orWhereLiteralLike` and `orWhereJsonArrayLiteralLike` in `Icon::scopeFuzzySearch` (3 errors on a fresh install: Larastan had accepted only `whereLiteralLike`, as a dynamic `where{Column}` call).
- **Failures that were swallowed are reported.** `IconCacheService`'s eight `catch` blocks that returned `false` silently now log a warning naming the method; the seed job's search-text refresh, whose comment said "Log but don't fail" and logged nothing, now counts failures and logs them once per chunk; `InformationService::getFtsLanguages()` logs before returning `[]`; and the icon manifest records a set that fails to load under `_stats.skipped` and names it in the file header instead of dropping it unseen.
- **An unreadable database no longer reads as "not seeded".** The auto-seed listener treated any error while checking for a pack's icons as "no icons yet" and went on to seed into the database it could not read. It now treats the database as unavailable, logs a warning and skips (auto-seeding is off by default).
- **The tests hold no credential literal.** `HostUserTest` generates its password with `TestCredentials`, and a new `NoLiteralCredentialsTest` (package-tools' `AssertsNoLiteralCredentials`, floor 150 files) fails on any literal left behind; it was seen failing on the old `'not-a-real-hash'` first.

## [0.1.0] - 2026-11-13

First release of `ichava/core`. The repository is published as a single commit; the 0.1.x tags cut between 2026-10-23 and 2026-10-27 (v0.1.0 to v0.1.3) are folded into this release, and their notes are kept below under *Archived history*.

### Added

- **One pack model, with a simple and an advanced path** (Proposal 2). Every set now registers as a `Data\PackDefinition` through `IconRegistry::register()`, built by the fluent `Support\Pack\PackBuilder` from a `config.json` (`PackBuilder::fromDirectory()`), from code (`PackBuilder::make('vendor/package', $filesPath)`), or both. Each builder method writes a key an existing reader consumes (`prefix`, `about`, `variant`, `defaultVariant`, `categories`, `kind`, `categoryKind`, `kindRule`, `itemKind`, `themeTwin`, `alias`/`aliases`, `defaultClass`, `defaultAttributes`, `fallback`, `providedBy`, `component`, `metadata`, `withOptions`, `when`). Fluent scalars replace the file's, maps merge per key, and fluent kind rules come first. `fromDirectory()`, `package()` and `custom-icons` all delegate to it, and a golden snapshot over 31 pack directories (19 estate packs and every fixture) proves registration is unchanged. `IconRegistry::definition()`/`definitionAt()` return what a set registered with, and a pack's constants class reads it through `Support\Pack\PackConfigReader`, so it sees the builder's overrides. `docs/tools/pack-registration.md`. `tests/Feature/PackBuilderTest.php`, `RegistrationGoldenTest.php`, `JsonConfigConstantsReadsDefinitionTest.php`.
- **`IconPackServiceProvider::pack(PackSpec $pack)`**, an optional hook for the advanced path. The default does nothing, so a pack that keeps everything in `config.json` is unchanged. `Support\Pack\PackSpec` shapes the default set (`set()`), adds a set (`addSet()`) or every config-bearing sub-directory of a path (`sets()`), adds Blade components (`component()`, `mainComponent()`) and names the config file (`configFile()`). `tests/Feature/PackSpecTest.php`, fixture `tests/fixtures/SpecPack`.
- **Bulk registration on the same path** (Proposal 3). `IconRegistry::registerMany(iterable $definitions, ?BulkOptions $options): BulkResult` registers definitions or builders as one run: one registrar id, `started` (the factory had no dispatcher), each set's `processing`/`registered`/`failed`, then one `completed` with the counts. A broken set is reported and skipped unless `BulkOptions::$failFast`. `PackBuilder::discover($basePath, $only)` lists the config-bearing sub-directories. `Data\BulkOptions`, `Data\BulkResult`. Core's bundled test set registers through it on every boot. `tests/Feature/BulkRegistrationTest.php`.
- **`components.short_prefix` and `components.enabled`** (Proposal 1). `View\ComponentPrefixes` registers the canonical `ichava-core` prefix always and the short one (default `ichava`, `ICHAVA_COMPONENT_SHORT_PREFIX`; null turns it off) beside it, validated against Blade's tag parser at boot. `components.enabled` false registers no core tag. Doctor's `component.short_prefix_shadowed` warns when a later provider has replaced the short alias. Packs follow the same two tiers: `<x-{vendor}-{package}::icon>` always, `<x-{package}-icon>` while the short prefix is on (C-08). `tests/Feature/ComponentNamespaceDeferralTest.php`.
- **A pack test kit** (P-03, P-04): `Testing\PackTestCase`, the base every pack suite extends; `Testing\PackConformance`, one method per pack rule (core-only dependency, pack type, PHPStan level, sibling constraints, sync caller, workflow permissions, stray text, SVG policy), each asserting how many files it read; and `Support\SvgInspector` (`policyViolations()`, `strayTextNodes()`). `tests/Unit/PackConformanceTest.php`, `SvgInspectorTest.php`.
- **`Contracts\ChecksPackUpdates` and `Contracts\DatabaseOperations`**, bound to `IconPackUpdateChecker` and `DatabaseOperationsService`; core's consumers depend on the contracts (C-06). `tests/Feature/ServiceContractsTest.php`.
- **`Services\IconSvgReader`**, the served-SVG pipeline with its collaborators injected; `Icon`'s accessor forwards to it (C-11). **`Support\RuntimeLimits`**, **`Support\PackConfigCache`**, **`Support\DiscoveryCacheGeneration`**.
- **`Support\IconPackServiceProvider`, the base a pack provider extends.** A pack declares `constantsClass()` and `componentClass()` and nothing else; the base names the package from the constants class, sets the path from the provider file, registers `config/{slug}.php` when the pack ships one, registers `<x-{slug}-icon>`, and registers `resources/assets/svg` with the registry, in the order every pack used. A pack built on it writes no `laranail/package-tools` type, so it can require `ichava/core` alone. `Support\ServiceProvider` is unchanged and still works for a provider that writes its own `configurePackage()`. `tests/Feature/IconPackServiceProviderTest.php`, with the `tests/fixtures/BasePack` fixture.
- **`IchavaConstants::PACK_COMPOSER_TYPE`** (`ichava-icon-set`), the composer `type` a pack declares so discovery can find it.
- **Kind resolution covers every D6 row** (K1, contract §1–2). Besides a category's `kind` and `package.kind`, a pack can now declare kind per item (`metadata.data.items.<item path>.kind`) and by ordered glob rule (`metadata.data.kinds.rules[]`, first match wins), and a host can override any of it in `ichava.ichava-core.kinds.overrides` (`'<vendor/pack | *>::<glob or exact item path>' => kind`, exact keys before globs). The order is host, item, rule, category, pack, then `icon`. New `Support\KindGlob` (`*`, `?`, whole-segment `**`; the contract's vector table is its test), `Support\KindResolver`, `Enums\KindSource` and the `final readonly` DTO `Data\KindResolution`; `PackConfigData::items()`/`kindRules()` read the new keys from the documented shape and the top level. `IconRegistry::kindOf()`, the renderer's size budget and `IconClassifier::kind()` all resolve through `KindResolver`; `IconRegistry::kindFor()` keeps its category/pack behaviour for its callers. A v0.1 `config.json` with no kind keys loads exactly as before. `tests/Unit/KindGlobTest.php`, `tests/Feature/KindResolutionTest.php`.
- **Each row records which rule decided its kind.** Migration `2026_11_04_000001_add_kind_source_to_ichava_icons` adds `kind_source` (string(16), default `default`) and `kind_rule` (string(255), nullable), additive on all four drivers and reversible. The seeder and the watcher write both from `IconClassifier::resolution()`, and both join change detection, so a new override re-files unchanged files without `--force`. `Icon::kindSource()` and the `kind_source` cast. `transformIcon()` adds `kind_source`; `kind_rule` stays out of the API because it can carry host config.
- **`Ichava::kindOf()` and `Ichava::kindResolution()`** on the facade (K5).
- **Per-kind counts per pack** (contract §5.2): `getStatistics()['by_package_kind']` (`[]` when nothing is seeded) and `by_kind` on each package in `getFilters()`, within the current filters. `getIcons()` takes several kinds (`'kind' => ['icon', 'illustration']`), OR-ed, duplicates collapsed.
- **`artisan about` reports kinds** (K3/D4): `Icons by kind`, `Default kind` (the first reader of `IconKind::default()`, K2/D3), `Kind sources` and `Kind overrides`.
- **Doctor kind checks** (contract §7): `kind.invalid_value`, `kind.invalid_glob`, `kind.override_invalid`, `kind.rule_unused`, `kind.item_missing`, `kind.drift` (with the seed command to run), and `kind.non_default`, all warnings. `--format=json` now prints every doctor check as `{id, status, count, detail}`. New `Services\KindDoctor`. `tests/Feature/KindDoctorTest.php`.
- **A kind heuristic that suggests and never applies** (D6 row 7, contract §3). `doctor --suggest-kinds[=default|all]` reads every SVG and suggests `illustration` for a default-row icon when three of `aspect`, `palette`, `bytes`, `elements` and `canvas` fire, one of them `bytes` or `elements`; a mostly suggested folder becomes one `<folder>/**` rule. Thresholds are `IchavaConstants::KIND_HEURISTIC_*`, shared with icon-sets-sync. Nothing writes a suggestion anywhere.
- **`<x-ichava-core::icon>`, the vendor-scoped spelling of the icon component** (V-B11). Core registers the `ichava-core` Blade prefix over the same component classes, plus the `ichava-core::icon` alias, so `<x-ichava-core::icon>` and `<x-ichava::icon>` resolve the same class and render the same bytes. Additive: the bare `ichava` prefix and alias are unchanged. `IchavaServiceProvider::SCOPED_COMPONENT_PREFIX`. `tests/Feature/ComponentNamespaceDeferralTest.php` reads Blade's live namespace and alias maps, and fails on any new unscoped core alias.
- **A `dark` twin on the icon component** (V-B10). `<x-ichava::icon name="…" dark="…">` renders both SVGs in a `<span class="ichava-themed">`, with `ichava-theme-light`/`ichava-theme-dark` classes and a nonce-carrying `<style>` that shows one at a time. New config `theme_variants.dark_mode` (`media`, by `prefers-color-scheme`, or `class`, by a `.dark` ancestor; `ICHAVA_DARK_MODE`) and `theme_variants.auto_dark` (`ICHAVA_AUTO_DARK`, off), which renders the twin a pack's category declares when no `dark` is passed. New `IconRegistry::themeTwin()`. Without `dark` and with `auto_dark` off the output is byte-identical to before (golden files). `tests/Feature/IconComponentDarkVariantTest.php`.
- **`IconRenderer::role(null)` omits the `role` attribute** (V-B9). The default stays `role="img"`, byte for byte. `tests/Feature/IconRendererRoleTest.php`.
- **`KindResolver::declaredResolution()`**, the resolver's category, pack and default rows as one entry point. `KindResolver::resolve()` ends in it, and `JsonConfigConstants::getCategoryKind()`/`getPackageKind()` now delegate to it, so a pack's constants class cannot disagree with the resolver. Same answers as before. `tests/Feature/JsonConfigKindDelegationTest.php`.
- **A test that a pack installs by being required** (W1): a fixture `installed.json` names a pack provider in `extra.laravel.providers`, and the pack is registered and seeded with no registration call. `tests/Feature/PackDiscoveryWiringTest.php`.

- **An icon's subcategory, `sub`.** `IconBrowserService::getIcons()` loads each term's `parent_id`, which tells a nested category from a top-level one, and the new `Icon::$primary_subcategory` returns the nested category the icon sits in (null at the top level), reading the loaded terms when they carry `parent_id` and querying otherwise. `transformIcon()` adds `sub`, the subcategory's slug; every other key is unchanged. This is the per-icon counterpart of the `subs[]` filter. `tests/Feature/IconSubcategoryTest.php` (all 4 cases fail on the previous code).

- **`icon-sets.json` carries `icon_counts` per set, split into `icon` and `illustration`.** `bin/sync-icon-sets.php` classifies each committed SVG by the registry's own rule: the first directory under `files/` is the category, and a category's `kind` overrides the pack's `package.kind`, which defaults to `icon`. The counts are files, like `icon_count`, so they always add up to it. The field is optional, so `IconSetCatalogService`'s six required fields are unchanged, and the nightly sync fills it in. Closes gap k2 of the release-0.1.0 plan. `tests/Unit/SyncIconSetsKindCountsTest.php`.
- **SVG kind, `icon` or `illustration`, end to end.** A pack declares kind in `config.json` per category (`metadata.data.categories.<slug>.kind`) with `package.kind` as the pack default and `icon` after that; `PackConfigData` parses it and `IconRegistry::fromDirectory()` records it at registration, so there is no second reader of the file. A new migration adds `ichava_icons.kind` (string, default `icon`, which is the backfill) with an index on `(kind, package)`, and a nullable `theme_variants` JSON column. `SeedIconsJob` and the file watcher both classify through a new `Support\IconClassifier` and write the kind; kind is part of change detection, so a re-seed without `--force` re-files unchanged files. New query surface: the `Enums\IconKind` enum, `Icon::scopeOfKind()`, `IconRegistry::kindFor()`/`kindOf()`, `JsonConfigConstants::getPackageKind()`/`getCategoryKind()`, a `kind` filter in `IconBrowserService::getIcons()`, a `kinds` facet in `getFilters()`, `by_kind` in `getStatistics()`, `kind` on tree nodes, and `kind`/`themes` in `transformIcon()`. Config: `kinds.default` (`ICHAVA_DEFAULT_KIND`). See `docs/kinds.md`. `tests/Feature/IconKindTest.php`.
- **Theme twins are variants, not items.** A category declaring `"theme_variants": {"dark": "-dark"}` pairs `scene-dark.svg` with `scene.svg`: the twin is recorded on the light file's row and gets no row of its own, and a twin row seeded earlier is removed on the next seed. A suffixed file with no light sibling stays an item. `Icon::themes()`, `hasTheme()` and `themeSvgContent()` serve the twin through the same sanitising pipeline as `svg_content`, which moved verbatim into a private `processedSvg()` for that.
- **Browser data from core** (wire-in plan core rows, gap review #2–#4). `IconBrowserService` has one filter path, `filteredQuery()`, behind the grid, the facets and the tree, adding `tags[]`, `keywords[]` and `subs[]` (nested categories and the variants within a category), and a `language` choice for full-text search on PostgreSQL (`FtsLanguageHelper::selectableLanguages()`, guarded by `guardLanguage()` through `validateLanguage()`). `getFilters($filters)` and `buildIconTree($filters)` take the same filters: each facet is counted over what the other filters select, and the tree over the selection; without filters both stay corpus-wide and cached. `getFilters()` gains `variants_by_package`, each pack's variants as the new `Data\VariantData` (label, description, attributes, preview icon, colour scheme, order, default) with the pack's translated `variant_descriptions` winning; the registry now loads every `*_descriptions` group into `labels`. JsonConfigConstants' variant getters read through `VariantData` and gain `getVariantData()`/`getVariantDataList()`. Packages carry `default: true` for the registry's default set and `kind`. Pack counts come from `DatabaseOperationsService::getPackageStatistics()`, and a parent category in the tree carries `total`, its subtree count from `IconTerm::getTotalIconCount()`. `SeedIconsJob` reads terms through `IconTerm::inPackage()`. `tests/Feature/BrowserDataWiringTest.php`.
- **`Actions\UpdatePreferences`**, the one entry point for a preferences write (packages, categories, search, sorting, UI preferences, tree state), so icon-browser's REST and Inertia routes behave alike. Each section goes through its `IconPreferenceService` setter; an unknown section is ignored, an unknown sort direction falls back to `asc`, and the result is cleaned by `validate()`. `tests/Feature/UpdatePreferencesTest.php`.
- **Status and a doctor.** `Ichava::status()` and `InformationService::status()` return `Data\StatusData` (lifecycle, registry conflicts, orphaned rows, discovery counts, last watcher scan, logging flags, last cache rebuild via a new `RecordCacheRebuild` listener, optimisation level and render fingerprint), with no absolute paths. `info status` prints it after the lifecycle block; `info doctor` checks packs, migrations, seeds, cache, the queue connection, host auth, the `ichava.admin` Gate, mounted browser routes and orphans, and exits non-zero when something required is missing. `info discover` shows each pack's layout.
- **Watcher controls.** `watch --package=<name>` rescans one pack now (`IconWatcherService::rescanPackage()`), `watch --refresh` records every pack's fingerprint (`refreshFingerprints()`, through `updateAll()`), and `watch` prints the last scan time. A synced pack's cached `config.json` is forgotten, and `IconCacheService::clearAll()` forgets every pack's (`configs` in its result), so an edited `config.json` is no longer served stale until the TTL.
- **Strict conflict mode.** `registry.strict_conflicts` (`ICHAVA_STRICT_CONFLICTS`, default off) throws `iconSetAlreadyRegistered`, `prefixConflict` or `bladeComponentConflict` instead of warning.
- **Both extension interfaces have implementers.** `Support\ServiceProvider` implements `IchavaPackageInterface` through the registry (version from Composer). A new `Drivers\DirectoryIconDriver` implements `IconDriverInterface` over one directory; `SvgDriver` itself cannot, because its `render()` takes a resolved `IconData`. See `docs/tools/query-api.md`, which also documents the model and event API the plan keeps.
- **Plug-and-play host user.** Ichava reads the host's signed-in user instead of running auth of its own. New contracts `Contracts\ResolvesUser` (default `Support\Auth\GuardUserResolver`, reading `ichava.ichava-core.auth.guard`, null for the default guard) and `Contracts\PresentsUser` (default `Support\Auth\DefaultUserPresenter`), the `Data\UserData` DTO (`id`, `name`, `avatarUrl`, `abilities`; no email, password or token, with an `auth.expose` opt-in that still refuses secrets), and `Ichava::resolveUserUsing()`, `presentUserUsing()`, `user()` and `currentUser()`. Config: `auth.guard`, `name_attribute`, `avatar_attribute`, `expose`, `abilities`. See `docs/host-user.md`. `tests/Feature/HostUserTest.php`.
- **Gates with safe defaults.** `ichava.admin` is defined as a denial when the host has not defined it, and `ichava.manage-cache` (the ability ichava/icon-browser checks) falls back to `ichava.admin` when the host defines admin but not manage-cache. Both are defined after every provider boots, so a host's own definitions win. With neither defined by the host, `manage-cache` stays undefined, so icon-browser keeps its "not configured" message.
- **Owner-keyed preferences contract.** `Contracts\OwnerPreferenceStore` (keyed `owner_type`/`owner_id` through `Data\PreferenceOwner`) is the contract icon-browser implements with its own table; core ships no migration for it. `PreferenceStore` now resolves to `Support\OwnerAwarePreferenceStore`, which routes a signed-in user to the bound owner store and keeps the session store for guests; with no owner store bound it delegates every call to the session store as before. On the host's `Login` event, `Listeners\MergeGuestPreferencesOnLogin` folds the guest's session preferences into the owner's store through `Actions\MergeGuestPreferences` (owner wins, lists unioned, collections unioned by id, guest cleared only after the write succeeds).
- **Host events.** `Events\FavoriteToggled`, `Events\CollectionChanged` and `Events\PreferencesChanged` are dispatched by `IconPreferenceService`, each carrying whether the write persisted. `IconRegistry` now dispatches the registration lifecycle: `processing`, `registered`, `completed` once per deduplication window, and `failed` on every failure (it rethrows as before).
- **Illustrations render at their own aspect and size limit.** `IconComponent`'s `lockAspectRatio` is now nullable and defaults to the icon's kind: icons still lock to a square, illustrations keep their viewBox aspect and a size preset sets only the width. An explicit value still wins. `kinds.max_file_size.<kind>` (`ICHAVA_ILLUSTRATION_MAX_FILE_SIZE`, 5 MB for illustrations) sets the file-size ceiling per kind, threaded through `SvgDriver::render()`/`load()` as a new optional trailing `$maxBytes` argument and applied by the watcher; icons keep `max_file_size`. A test pins that a multicolour illustration keeps every colour and gradient, with and without the monochrome conversion.

### Changed

- Docs, config comments and test notes name icon-browser where they named react-icon-browser, which is retired: the browser that shares the SVG caps and monochrome rule, and its svg-baseline spec, live in icon-browser since 2026-11-12. CHANGELOG history is unchanged.

- **The Twemoji pack is `ichava/icon-sets-twemoji`** (owner, 2026-11-05: forward only, no aliases). The emoji pack ships Twemoji only and was renamed from `ichava/icon-sets-emoji`. `icon-sets.json` lists it under key `twemoji` (was `emoji`), package and repository `ichava/icon-sets-twemoji` and title `Twemoji`, so `ichava::ichava-core.install twemoji` installs it and `emoji` is no longer a key; the OpenMoji entry's description follows that pack's `config.json`. The docs pack table, architecture diagrams, pack-docs link and `check-updates` example name the new package, and the registration golden's fixture moved to `RegistrationGolden/twemoji` with the pack's current `config.json`. Stored ids `ichava/icon-sets-emoji::twemoji/...` no longer resolve; hosts delete them and re-seed the pack. `NoFormerTwemojiPackNameTest` fails if the old name appears anywhere in this repository outside this changelog (proven red on a planted line).
- **`icon-sets.json` records each pack's `visibility`** (`public` or `private`), synced by `bin/sync-icon-sets.php` from the repos API and kept when a response does not state it (F-02). Documented under *The pack catalogue* in `docs/tools/artisan-commands.md`. `tests/Unit/SyncIconSetsVisibilityTest.php`.
- **The generic Blade snippet uses a prefix this host registers**: the short one while `components.short_prefix` names one, `ichava-core` when it is off (`ComponentPrefixes::snippetPrefix()`).
- **`IconDriverInterface` states `SvgDriver`'s real API** (`render(IconData …)`, `load(string $path …)`), `SvgDriver` implements it, the provider binds it, and `IconRegistry`, `IconSvgReader` and `DirectoryIconDriver` depend on it (C-17). The interface's old directory methods (`all`, `has`, `setConfig`, `getConfig`, `setIconPath`, `getIconPath`) are gone from it; `DirectoryIconDriver` keeps them as its own API. `IconRegistry::driver()` returns the interface. `tests/Feature/IconDriverContractTest.php`.
- **`IconSetBuilder::cache(false)` turns the lookup cache off.** It set a flag nothing read. Caching stays on by default. `tests/Unit/IconSetBuilderCacheTest.php`.
- **`components.test_icons` has a reader**: `ComponentPrefixes::testIconsEnabled()`, false whenever `components.enabled` is. `tests/Feature/TestIconsComponentKeyTest.php`.
- **A pack's `config.defaults` applies wherever the pack renders** (P-06). The registry applies `config.defaults.class`, `.attributes`, `.stroke_width` (as `stroke-width`) and `.fallback` to the set it builds, so `<x-ichava::icon>`, the pack's own tag and `IconRegistry::render()` draw the same attributes. Before, a pack's defaults lived in its `IconComponent` subclass and reached its own tag only. `tests/Feature/PackConfigDefaultsTest.php`.
- **The pack base providers live in `Providers\`** (C-07): `Support\IconPackServiceProvider` is `Providers\IconPackServiceProvider`, and `Support\ServiceProvider` is `Providers\PackServiceProvider`. No alias is left at the old names; a pack changes one `use` line. `tests/Unit/ProvidersNamespaceTest.php`.
- **`custom-icons.sets` keys take effect** (C-09): `enabled`, `prefix`, `default_class`, `default_attributes`, `fallback`, `variants`, `default_variant`, `supports_categories`, `blade_namespace`, `blade_component`, plus `package` for a directory without a `config.json` and `bulk`/`only` for several sets. Before, only `path` was read. `tests/Feature/CustomIconSetsTest.php`.
- **`registerBulkIconSets()`/`IchavaRegistrar` apply what they are given** (C-10): each set's values are applied as builder overrides, an empty map registers every set, the five write-only settings gain readers, `statistics()` returns the run's `BulkResult`, and `enableLogging()` logs before or after `configure()`.
- **`package()` registrations carry the full metadata** (C-03), the same as `fromDirectory()`.
- **Actions expose one `handle()`** (C-13): `BuildIconUsageSyntax`, `ClearDiscoveryCaches`, `DiscoverInstalledPackages` and `SearchIconsInDatabase` no longer use `__invoke()`. `Actions\CountSvgFiles` is `Support\SvgFileCounter`. `ClearDiscoveryCaches::generation()` is `DiscoveryCacheGeneration::current()`. `tests/Unit/ActionShapeTest.php`.
- **Concrete classes are `final` by default** (C-14): 19 classes nothing extends or mocks; `tests/Unit/FinalByDefaultTest.php` lists the 7 that stay open and why.
- **Collaborators are injected** (C-05): `IconRegistry` takes `IconCacheService`, `Filesystem` and `SvgFileCounter`; `IchavaSessionManager` takes `IchavaLogger`; the watcher no longer reaches `ConfigurationService`. `tests/Unit/ContainerReachInTest.php`, `tests/Feature/WatcherCacheDecouplingTest.php`.
- **One reader of `config.json` per concern** (C-04): the terms seeder seeds variants from the registry's `variant_metadata`, and `ConfigurationService` parses through `Helpers::loadConfigJson()`.
- **Served SVGs are read through `SvgDriver::load()`** (C-12), so the model path refuses a symlink and a file under `MIN_SVG_FILE_SIZE` as the driver does. 0 of 246,854 pack SVGs are under the minimum or symlinked. `tests/Feature/SvgModelReadsThroughDriverTest.php`.
- **Icon's morph alias is `ichava-icon`, not `icon`** (C-02). The morph map is one flat map per application, so a host or package mapping its own model to `icon` silently replaced core's entry, and every `ichava_icon_termables` row then loaded the wrong model. `Icon::MORPH_ALIAS` is now `ichava-icon`. Migration `2026_11_05_000001_namespace_icon_morph_alias` moves stored `termable_type = 'icon'` rows to it and reinstalls the PostgreSQL search-text functions; `down()` reverses both. Once every provider has registered, boot throws `IchavaException::invalidConfiguration` if the live map resolves `ichava-icon` to any class other than `Icon`. There is no fallback to `icon`. Run `php artisan migrate` after upgrading. `tests/Feature/IconMorphAliasTest.php`.
- **Ichava no longer changes the host's PHP limits** (C-01). The provider raised `memory_limit` and lifted `max_execution_time` while it registered, so every request and command in a host application ran without its own time limit. It also read `runtime.*` before the config had merged, so the shipped `2G` default never took effect and a code fallback of `1G` did. The limits now apply only inside Ichava's own seed, cache and watch commands, `IchavaSeeder::run()` and `SeedIconsJob`, through the new `Support\RuntimeLimits::scope()`, which reads the merged config and restores the previous values when the operation returns or throws. A `SeedIconsJob` now runs under `runtime.memory_limit` (default `2G`) with its own `timeout`, where it set a fixed `512M`. A host that relied on Ichava lifting its limits sets them itself. `tests/Feature/RuntimeLimitsScopeTest.php`.
- **The icon-sets catalog lists `ichava/icon-sets-openmoji` and counts emoji as Twemoji only.** `icon-sets.json` gains the openmoji set (8,568 icons, `latest_version` null until the pack is tagged), and the emoji set's count, description and licence follow icon-sets-emoji#99 (3,435 Twemoji icons; OpenMoji moved out). `docs/installation.md`'s pack table follows, as `InstallationPackTableTest` requires. Edited by hand: `bin/sync-icon-sets.php` counts a pack at its latest tag, and emoji's `v0.1.0` still carries the OpenMoji sets until the release re-squash, so the nightly sync will propose emoji's old count back until then.
- **The sanitiser keeps `display`, `color` and `marker-*`, each behind a value guard** (parity with ichava/icon-sets-sync#85). A dry run of OpenMoji 17 stripped `display="none"` from 13 subdivision flags, so their hidden shapes would render. `resources/security/svg-policy.json` now matches icon-sets-sync's copy byte for byte (sha256 `7a7c07fd…`): it allows the five names and adds `_allowedAttributes_addendum_presentation`. `display` must be bare keywords, `color` must pass `SvgCssGuard`, and `marker-start`/`marker-mid`/`marker-end` must be `none` or `url(#id)`; `display="url(x)"`, `marker-end="url(https://e/x)"`, `color: expression(…)` and `sodipodi:docname` are still stripped. The sanitiser also drops non-whitespace text and CDATA directly under `<svg>` or `<g>` and keeps the indentation; text in `<title>`, `<desc>`, `<text>` and `<tspan>` is untouched. Across 142,247 pack SVGs, 36 outputs changed: 17 for `display`, 17 for `color`, and 2 for stray text (OpenMoji's 1F684 high-speed train, eos-icons' link-off). `RENDER_PIPELINE_VERSION` is now 4, because the stray-text rule changes output that the attribute hash does not see. `tests/Unit/SvgPresentationParityTest.php`, with `tests/fixtures/svg/presentation-vectors.json` shared with react-icon-browser and js-icon-components.
- **Doctor's `--format=json` prints a report** instead of the table: `{passed, checks: [...]}`. The table output and the exit code are unchanged.
- **Kind decides render-time budgets by every row.** `IconRegistry::render()` and `kindOf()` used the category and pack kind only; an item or rule kind now applies too, so render agrees with the stored row.

- **Documentation links point at each repository's own `docs/`** (Sim, 2026-11-03: "all ichava repos have docs in their respective repos. thats by design"). Links to `opensource.simtabi.com/documentation/ichava/...` and the `opensource.simtabi.com/products/ichava/...` homepage, which answer 404 for every ichava page, now go to the matching `docs/*.md` on GitHub, or to the repository itself. Each target was checked to exist on that repository's `main`. The manifest's `homepage` and `support.docs` follow.
- **The author and contact address is `ichava@simtabi.com`** (W-11, Sim 2026-11-03), replacing the community address `opensource@simtabi.com` wherever this repository named it. Vulnerability reports still go to `security@simtabi.com`. The test that guards the address expects `ichava@` now.
- **The SVG policy's `_always_blocked_comment` describes the parked brand logos.** The five raster-wrapping brand logos it called "render blank" are now parked outside their pack's registered assets (OQ-018), so the comment says so. Only that underscore-prefixed comment changed; the policy is identical. The copies in icon-sets-sync and react-icon-browser are re-synced to the new digest (`950214c5828531987ecfa72f1055ab3491c3c664336eaca657cc04907400d390`).

- **Release tooling starts from 0.1.0.** `.release-please-manifest.json` reads `0.1.0` and `release-please-config.json` no longer names a `bootstrap-sha`, so after the hand-cut `v0.1.0` tag release-please proposes `0.1.1` next. `composer.json` describes the package as it ships (it named a scaffolder core no longer carries) and the README gains the Packagist badge and a quick start.
- **Release-prep guard: every `ichava/*` constraint admits 0.1.0.** `tests/Unit/SiblingConstraintsTest.php` (the packs' copy, unchanged) fails when a constraint in `require` or `require-dev` excludes the released 0.1.0, and when it finds none to check; `composer/semver` is a direct dev dependency for it. CI's test and database jobs alias `ichava/icon-sets-package-scaffolder`'s `main` into the 0.1 line before installing, print the commit it resolved, and restore `composer.json` before the tests run, so the guard reads the committed constraints.

- **`transformIcon()`'s `svg_url` follows icon-browser's REST API to `/api/v1`.** It resolves the route named `ichava.api.v1.icons.svg`, the name icon-browser gives the SVG endpoint once its API is mounted under `/api/v1`; it is null, as before, when that route is not registered. Against an icon-browser that still names the route `ichava.api.icons.svg`, `svg_url` is null and tiles render from `svg_content`.

- **Shipped config keys are read where they claim to act** (wire-in plan, core config rows; live defect D3). `registerLogChannels()` and the Horizon supervisor read `logging.channels.*` and `queue.horizon.supervisor.*` instead of calling `env()` in the provider, which returned null under `config:cache` and dropped every host override; the channels register once config has merged (`packageRegistered()`), and the `ichava-audit` channel is now in config too. `queue.connection` sets the seeding job's connection. `optimization.level` and per-pass overrides build `SvgProcessingService` (`SvgProcessingService::fromConfig()`, `runsOptimizerPass()`), and overrides join the render fingerprint; the four pass flags now ship as null ("follow the level"), which keeps the old output. `test.enabled`/`test.path` decide whether and from where the test set registers. `separators.category` joins category and icon and must differ from `separators.path`. `validation.icon_path_pattern`/`icon_name_pattern` are fixed to accept every real path and applied after the built-in checks, so they can only narrow them. `tests/Feature/ConfigWiringTest.php` (all 12 cases fail on the previous code).
- **`IconDiscoveryService::getOrphanedPackages()` reports leftover rows.** It compared the registry with installed Composer packages, so it only ever named sets registered outside Composer. It now returns packages that have seeded icons but no registered pack.
- **Behaviour changes from decisions 8, 9 and 13**, each a new default: the main `ichava` log channel logs at `warning` (was `info`); the Horizon supervisor runs 3 processes in every environment (production was 5, config said 25); a pack under `database.smart_queue_threshold` (5,000) icons seeds synchronously without `--sync`; `defaults.class` (`w-6 h-6`) and `defaults.attributes` now reach `<x-ichava::icon>`, the class only when the caller passed no class and no size.
- **A size preset no longer discards the caller's class.** `<x-ichava::icon class="text-red-500" size="lg">` rendered `class="icon-lg"`; the size layer now merges through `ManagesSizes::mergeWithAttributes()`, so both classes survive.
- **Seeding logs through the logger's one path.** Dispatch goes through `IchavaLogger::jobDispatched()`, a failed `SeedIconsJob` through `jobFailed()`, and a vanished file through `seedingWarning()`, all on the seeding channel. The last generic `new IchavaException(...)` (in `IchavaSeeder`) is `IchavaException::seedingFailed()`, and `PathResolver::ensureDirectory()` throws `directoryNotFound()`; a test fails on any generic throw in `src/`.

- **`app(PreferenceStore::class)` is an `OwnerAwarePreferenceStore`, not an `IchavaSessionManager`.** Behaviour is unchanged with no owner store bound; only code that checked the concrete class sees the difference.
- **`IconComponent::$lockAspectRatio` is `?bool` and defaults to null**, meaning "follow the icon's kind". Icons lock exactly as before; an illustration given a size preset now keeps its aspect instead of being squared. Passing `true` or `false` behaves as before.
- **Registration fires `processing` and `completed` around `registered`, and `failed` on a throw.** Listeners that matched every `IconRegistrationEvent` without checking the action now see three events per announced registration instead of one.

- **PHPStan analyses all of `src/` at level max, with no exclusions and no baseline.** `src/Providers`, `src/Commands`, `src/Jobs`, `src/Listeners`, `src/View` and `src/Facades` were excluded from analysis; bringing them in surfaced 304 findings, fixed in code: typed array shapes and lists on command and job helpers, typed container and scheduler closures in the provider, corrected `IchavaFacade` `@method` tags (one named a class that does not exist, `Interfaces\IconSetInterface`), `@phpstan-impure` on `DatabaseOperationsService::tablesExist()`, and narrowing of `mixed` config, env, console and progress values. The narrowing goes through a new internal `Support\Coerce`, which returns exactly what the bare cast returned for every scalar and null (`tests/Unit/CoerceTest.php` pins that). Valid input behaves as before. Malformed input now falls back instead of throwing a `TypeError`: a non-string option or config value reads as unset, `--format=json` throws a `JsonException` on unencodable data rather than printing nothing, and a log file that vanishes between listing and reading is counted as failed by `cleanup-logs`. The provider's direct `env()` reads go through one private method carrying the one `larastan.noEnvCallsOutsideOfConfig` waiver, since routing them through `config()` would change defaults (its log level and Horizon `maxProcesses` differ from `config/ichava-core.php`). Two errors stay ignored in `phpstan.neon.dist`, each pinned to one file and a count of 1, both PHPStan limitations with traits: `HasIconSetVariants` has no user inside this repository (the icon packs use it), and `HasIconSizing`'s `?? true` default reads as redundant in `IconComponent`'s context. (The `HasIconSizing` ignore is gone again: `lockAspectRatio` is nullable now, so the default is reachable and one ignore remains.) The repo-wide `trait.unused` ignore is gone. `tests/Unit/PhpstanLevelTest.php` now also fails if `excludePaths` names any of the six directories or an ignore lacks a path and count.
- **Every workflow runs on every pull request.** The `paths-ignore: '**.md'` and `paths:` filters are removed from the `pull_request` triggers, so every check reports on every pull request and can be a required status check on `main`. A path-filtered required check never reports on the pull requests it skips, and blocks them for good.
- **The package names Simtabi LLC as its author** (W-20, XR-3). The `composer.json` author was a person with a personal address; it is now `Simtabi LLC <opensource@simtabi.com>`, the community role address, following the 2026-10-28 decision that no personal name or email is published. `tests/Unit/NoPersonalIdentityTest.php` reads `composer.json`, `README.md`, `LICENSE`, `docs/` and `src/` and fails on a personal name or address, with a floor on the files it read.
- **PHPStan runs at level max, with no baseline** (Wave 2, workstream B). Raising the level from 5 to max surfaced 1,060 findings across 57 files, all fixed in code: precise array shapes, list and generic types, `@phpstan-assert-if-true` guards on cached values, and narrowing of `mixed` config, cache and JSON values to the default each read site already used. No `@phpstan-ignore` was added and the empty `phpstan-baseline.neon` is gone. Valid input behaves as before; malformed input (a non-string config value, a corrupt cache entry, a non-object `config.json`) now falls back to the existing default or throws a named exception where it used to throw a `TypeError`. `tests/Unit/PhpstanLevelTest.php` reads `phpstan.neon.dist` and fails if the level is not `max` or a baseline returns. That step left `Providers`, `Commands`, `Jobs`, `Listeners`, `View` and `Facades` excluded; the entry above brought them in.
- **PHPStan runs at level 5, with Larastan** (C3; it ran at level 0; the first step towards the level-max entries above). Larastan teaches PHPStan Eloquent, which took the level-5 findings from 101 to 60. The rest are fixed: Eloquent relation generics, `@property` docs for the accessors, and a typed driver lookup for the scopes. Six were real bugs, listed under Fixed. Where PHPStan calls code redundant that the preserve rule keeps (a public constant, fluent properties nothing reads yet, defensive guards, and two `catch` blocks whose widening would change failure behaviour), a one-line `@phpstan-ignore` gives the reason in place. The traits used only from the excluded `View` and `Commands` paths are ignored in config until those paths are analysed.

### Removed

- **`IchavaServiceProvider::isIchavaQueueCommand()`**, unused since C-01 moved the runtime limits into `RuntimeLimits`. **`IconSetBuilder::$discoveredIcons` and `$initialized`**, which nothing wrote or read.
- **Forward-only renames, with no alias left behind** (owner, 2026-11-05): `Support\IconPackServiceProvider` and `Support\ServiceProvider` (now `Providers\IconPackServiceProvider`, `Providers\PackServiceProvider`), `Actions\CountSvgFiles` (now `Support\SvgFileCounter`), `ClearDiscoveryCaches::generation()` (now `DiscoveryCacheGeneration::current()`), and `__invoke()` on four actions (now `handle()`). Every caller in the estate moves in the same sweep; each is recorded in the deprecations audit.
- **The bare `icon` morph alias** (now `ichava-icon`; the migration moves stored rows).
The estate is forward-only (owner, 2026-11-05: "never support legacy only forward"). Nothing has been released, so these compatibility paths go rather than stay beside their replacements.

- **The top-level `variants` / `categories` / `items` / `kinds` fallback in `config.json`.** `PackConfigData` reads `metadata.data` only, the shape every pack and the scaffolder's stub ship; doctor's kind checks always name `metadata.data.…` keys. No `config.json` in the estate used the top level (43 read; the one hit was the test fixture that pinned the fallback, which now pins that the top level is ignored).
- **The `ichava` container alias for `Ichava::class`.** The facade resolves `Ichava::class`; nothing in the estate or the demos called `app('ichava')`, `resolve('ichava')` or `make('ichava')`. Resolve `Ichava::class`, or use the facade.
- **`IconDiscoveryService::registerPackage()`**, documented as "for testing/legacy purposes". It wrote a cache key nothing read, and had no caller.
- **`IconPreferenceService`'s pre-taxonomy fallback.** The available categories and variants were read from `ichava_icons.category` / `variant` when `ichava_icon_terms` did not exist; core's first migration creates that table, so they are read from it alone.
- **Moving a set between packs (`package.replaces`, D9).** It existed so that `ichava/icon-sets-emoji::openmoji-*` ids kept resolving after OpenMoji moved to `ichava/icon-sets-openmoji`. The owner removed the emoji copies (2026-11-05), so nothing declares it any more. Gone with it: `Support\PackAliases`, `PackConfigData::replaces()` and `deprecatedCategories()`, `IconRegistry::canonicalId()`, `isReplaced()` and `packAliases()`, `Ichava::canonicalId()`, `IchavaLogger::deprecation()`, the seeder's and the watcher's skip of replaced items, and doctor's `alias.deprecated_ids` and `alias.replacement_missing`. A `package.replaces` key or a category's `deprecated` marker in `config.json` is now ignored. An OpenMoji id is `ichava/icon-sets-openmoji::openmoji-color/…`.
- `tests/Unit/NoDeprecatedSymbolsTest.php` fails if an `@deprecated` tag appears anywhere in `src/` (it asserts it read at least 100 files).

- **Dead members the release-0.1.0 wire-in plan marks for removal** (each had no caller in core, icon-browser, the packs, the scaffolder or ichava.com; measured with `git grep -w` against `origin/main`): `SvgDriver::getViewBox()`/`getDimensions()` (duplicates of the stored viewbox, and `width=` matched `stroke-width`); `JsonConfigConstants::getVariantSuffix()`, `getBaseSvgPath()`, `getCategoryPaths()`, `getVariantPaths()`; `IchavaConstants::RATE_LIMIT_CACHE`, `getCacheTTL()`, `getSvgSizeLimits()`, `getPathLimits()`; `IconTerm::scopeWithIconCount()`, `getDepth()`; ten `IchavaException` constructors with no throw site (`missingMethodImplementation`, `invalidIconSetClass`, `fileOperationFailed`, `cacheFailure`, `serviceFailure`, `discoveryFailed`, `browserOperationFailed`, `httpRequestFailed`, `invalidData`, `classNotFound`); `FtsLanguageHelper::buildMultilingualQuery()`, `buildSingleLanguageQuery()`, `getAvailableLanguages()`; `PathResolver::packageRootFromProvider()`, `svgPathFromProvider()`; `DeferredIconsRegistry::getRegisteredIds()`; `ServiceProvider::ICON_ECOSYSTEM_NAME`; `IconRegistrationEvent::MODE_*`; `IconBrowserService`'s unused `$discoveryService` constructor argument; `CacheOperationsService::getManifest()` (returned absolute paths); `IconDiscoveryService::getRegisteredPackages()`, `getIconSvg()` and `renderIconSvg()` (both returned **unsanitised** SVG), `scanIconDirectory()`; `DatabaseOperationsService::ensureTablesExist()`; `IconSetBuilder::getMergedSets()`; `IconWatcherService::getWatchedDirectories()`, `clearFingerprints()`, `extractCategory()`; `IconCacheService::clearDiscovery()`, `warmUp()`, `formatSize()`, `clearAndRefresh()`, `setTtl()`, `getTtl()`, `setPrefix()`; `IconRegistry::getByIconSet()`; `ManagesAttributes::setAttributes()`, `addClass()`, `clearAttributes()`, `renderAttributes()` and `ManagesSizes::toInlineStyle()` (mutated a singleton; `IconRenderer` is the per-render API). Config keys `security.sanitize`, `svg.tag`, `svg.extensions`; translation keys `errors.log_dir_missing`, `info.dry_run_notice`.
- **`.parked/`** and its three tests. The docs that still taught `JobProgressTracker` and `$seeder->getStatus()` now point at `SeederRunTracker` and `Bus::findBatch()`.
- **`ConfigurationService::CACHE_TTL`**, a private constant nothing read, with the `@phpstan-ignore` comment that wrongly called it a public constant kept for outside callers. A private constant has no outside callers.
- **`IconBrowserService::shortIconRef()`**, deprecated in 0.1.3 (Sim's call: remove deprecations rather than carry them). It only fed the broken generic snippet, its `set:path` reference is one the registry refuses, and nothing in the ichava packages calls it. Use `fullIconPath()`.

### Fixed

- **The nightly catalogue sync updates the installation guide's pack table with the catalogue.** `bin/sync-icon-sets.php` rewrote `icon-sets.json` alone, so a count change opened a pull request that `InstallationPackTableTest` failed: #179 moved tabler to 6,287 and openmoji to 8,990 while `docs/installation.md` still said 6,257 and 8,568. After writing the catalogue, the script now sets each table row's count from it with `withPackTableCounts()`, and the workflow commits both files. Rows, order and repositories are left as written, so a set added or removed still fails the table test. `tests/Unit/SyncIconSetsDocTableTest.php` covers it (proven red by leaving the counts alone).
- **The nightly catalogue sync no longer puts Twemoji's pre-split values back.** `bin/sync-icon-sets.php` reads each pack at its latest tag, and `icon-sets-twemoji`'s `v0.1.0` still holds OpenMoji, so #176 proposed 10,567 "Emoji Sets" over the recorded 3,435 "Twemoji". A set in `icon-sets.json` may now carry a `hold` (`tag`, `commit`, `reason`): while that tag is the latest release at that commit the sync keeps the set's snapshot, and the hold drops itself once a newer tag is cut or the tag moves. The twemoji set is held at `v0.1.0`. `tests/Unit/SyncIconSetsHoldTest.php` covers it (proven red by ignoring the commit).
- **A pack listed with the application boots again.** `PackConfigCache` resolved the cache store when it was built, and a pack's constants class builds it while the providers are still registering, before the store exists, so every pack failed to boot with `Target class [cache] does not exist` (found running the packs against #172). The store is now resolved when it is used. Core's own pack tests registered their fixture after boot, which is why none saw it; `tests/Feature/PackBootsInProviderListTest.php` lists the fixture with the application.
- **`InformationService::discoverPackages()` finds the installed packs.** It globbed `vendor/*/ichava-*`, which matches no pack (packs install as `vendor/ichava/icon-sets-*`), and reported `registered` through `IconRegistry::has()`, which looks up an icon, not a package, so `ichava::ichava-core.info discover` listed nothing. It now asks `Composer\InstalledVersions` for every package of type `ichava-icon-set` and reports `registered` through `IconRegistry::isRegistered()`. The signature and return shape are unchanged. A pack is identified by its composer type and nothing else (owner, 2026-11-05): the `vendor/*/ichava-*` directory glob is removed, since no pack in the estate matched it, and the `platform/ichava` scan now keeps only a directory whose composer.json declares `ichava-icon-set`, keyed by that file's `name` instead of `ichava/<directory>`. A checkout there without the type is no longer listed. `tests/Feature/InstalledPackDiscoveryTest.php`.
- **The installation guide no longer says core is on Packagist.** Nothing in the family is (`repo.packagist.org` answers 404 for core, every pack and the four `laranail/*` packages). `docs/installation.md` step 1 is now the one place that lists the repositories an application adds, `ichava/core` included; the README and every pack link to it.
- **The US and UM flags keep their stars.** Both draw the fifty stars as one `<marker>` repeated by `marker-mid="url(#us-a)"`, and `resources/security/svg-policy.json` did not allow `<marker>`, so the sanitiser removed it and the reference pointed at nothing. The policy now allows `<marker>` and its geometry (`refX`, `refY`, `markerWidth`, `markerHeight`, `orient`, `markerUnits`), the same bytes as ichava/icon-sets-sync#91. Scripts, `on*` handlers and external `href` on or inside a marker are still stripped, and `marker-*` still take only `none` or `url(#fragment)`. `tests/fixtures/svg/presentation-vectors.json` gains 8 attribute rows and 6 whole-document rows, which `SvgPresentationParityTest` runs through the full sanitiser.
- **The discovery-cache tests no longer fail under `--parallel`.** The services write through `cache()->store('file')`, and Testbench points that store at one directory under `vendor/`, shared by every test and every parallel worker. Two workers searching for the same term wrote the same key, so one read the other's result against its own empty database, and a `flush()` in one worker deleted directories another was scanning (`UnexpectedValueException`). `DiscoveryCacheInvalidationTest` or `DiscoveryActionsTest` failed in 6 of 10 parallel runs; with each test owning a temporary file-cache directory, 10 of 10 pass. Test-only: no production code changed. `tests/Feature/FileCacheIsolationTest.php`.

- **The guest-to-user preference merge on sign-in now sees the guest's preferences.** `IchavaSessionManager::put()` writes through Laravel's session, which nests a dotted key (`ichava.preferences` is held as `['ichava' => ['preferences' => ...]]`), while `all()` and `clear()` scanned the session's top-level keys for a literal `ichava.` prefix that a nested write never produces. So `all()` was always empty, `clear()` removed nothing, and `MergeGuestPreferences` folded nothing into the signed-in owner's store. Both now read and clear the nested entry, and still handle a literal top-level `ichava.<key>`. `tests/Feature/SessionGuestMergeTest.php` (4 of its 5 cases fail on the previous code).

- **Category and variant names are searchable on PostgreSQL.** Core registers the morph alias `icon` for `Icon`, and the seeder writes it to every `termable_type`, but three readers compared that column with the class name, so no attached term ever matched. `Icon::scopeSearch()`'s PostgreSQL clause, the search-text functions the create-tables migration installs, and `IconTerm::getTotalIconCount()` (which returned 0 on every driver) now use the alias, held once as `Icon::MORPH_ALIAS` and registered in the morph map from there. A new migration, PostgreSQL only, recreates the installed functions with the alias and rebuilds `search_text` for existing icons; it honours `ICHAVA_SKIP_FTS_BACKFILL` and does nothing on SQLite, MySQL or MariaDB. The function SQL moved verbatim into an internal `Support\Database\IconSearchTextFunctions` so both migrations share it. `tests/Feature/TermSearchMorphTypeTest.php` searches by category and variant name on PostgreSQL, `tests/Unit/IconTermTotalIconCountTest.php` counts on any driver, and `tests/Unit/TermableTypeComparisonGuardTest.php` fails if a `termable_type` comparison in `src/` or `database/` uses the class name.
- **The config key core registers is pinned, and the docs name it** (C-F2). Core merges its config at `ichava.ichava-core.*`, which every read site in `src/` uses, but `docs/environment.md`, `architecture.md`, `troubleshooting.md`, two recipes, the Artisan reference and a dozen source comments still named `ichava.core.*` or a bare `ichava.<section>.*`, and following them in `tinker` returned null. All now say `ichava.ichava-core.*`. `tests/Feature/ConfigKeyNamespaceTest.php` asserts the shipped keys resolve there, that `ichava.core` is empty, and that every `config('ichava…')` literal under `src/` starts with `ichava.ichava-core`, with floors on the files and reads it inspected.
- **Cache hits are validated again before they are returned** (C-F1). `IconCacheService::remember()` gains an optional, named `expects:` argument (a class, or a `get_debug_type()` name such as `array` or `string`) and checks every hit against it; an entry that unserializes to `__PHP_Incomplete_Class` is refused whatever `expects` says. A refused entry is evicted and rebuilt, so a payload written by another build repairs itself on the next read instead of failing at the first typed boundary until its TTL runs out. The callers that cache arrays and strings (`IconSetBuilder::get()`/`all()`, `Icon::getPackageCounts()`, the SVG content cache, database search and the three browser caches) now pass it. `ichava.ichava-core.cache.version`, which is part of every key, reads `ICHAVA_CACHE_VERSION` (default `v2`), so bumping it abandons every existing entry. Existing two- and three-argument calls work unchanged. `tests/Feature/CachePoisoningTest.php` runs on the `file` driver, since the suite's `array` store never serializes.

- **Search results carry their category and variant.** `SearchIconsInDatabase`, behind `Ichava::search()` and `IconDiscoveryService::searchIcons()`, read `category` and `variant` off the icons table, which has no such columns, so both were null in every result and in the usage syntax. They now come from the eager-loaded terms.
- **Filtering a search by category works.** It ran `whereIn('category', …)` against that missing column, an SQL error on every driver. It now matches term slugs through `whereHas('categories')`.
- **`viewbox`, `width` and `height` read the icon's `attributes` column.** The accessors, and `getSvgAttribute()` / `setSvgAttribute()`, read Eloquent's internal `$this->attributes`, the row's raw columns, so they always returned null, and setting one threw. The seeder does not fill that column yet, so the API's output is unchanged today; the accessors now work when it is filled.
- **The icons manifest records each set's path.** `IconsManifest::write()` read `IconSetConfig::$path`, which does not exist, so every set's `path` was null. It is the set's `basePath`.
- **A merged icon set's config can be built.** `buildMergedConfig()` called the fluent setters `path()`, `paths()` and `defaultAttributes()` with no argument, and a `supportsCategories()` method no set has, so it could only throw. It now reads each set's resolved config. Nothing builds a merged set yet.
- **The browser listing's search passes only the query.** `fuzzySearch()` was given a second argument, a limit the scope never read.
- **The docs name the current publish tag and middleware alias.** `docs/architecture.md` and `docs/troubleshooting.md` told readers to publish with `--tag=ichava-assets` and listed the legacy `ichava.api.security` alias, both being removed from ichava/icon-browser. They now name `--tag=ichava::icon-browser-assets` and `ichava.security`.

`tests/Feature/SearchResultTermsTest.php`, `tests/Feature/IconSvgAttributesTest.php` and a new case in `tests/Feature/IconsManifestWriteTest.php` cover the first four, and fail on the old code.

### Security

- **Conflict floors for four Symfony components** (`composer audit`, 2026-11-05). `symfony/http-foundation`, `http-kernel`, `routing` and `yaml` below 7.4.23, or from 8.0 below 8.1.11, carry seven advisories (among them CVE-2026-118514, HEAD requests bypassing `access_control` methods, and CVE-2026-118516, host placeholders matching the start of the path; PKSA-nktx-f1n1-b4yd, YAML parse-time blow-up). `composer.json` now declares them as `conflict`, which Composer also applies when core is a dependency, so a pack or application installing core cannot resolve a vulnerable release.
- **The CSS `url()` guard can no longer be bypassed** (S1, 2026-11-04 security audit). The guard matched the literal characters `url(`. So a CSS escape (`\75rl(`, `\000075rl(`, `u\rl(`), a comment inside the token (`u/**/rl(`), or a fetching function with no `url(` in it (`image-set(`, `-webkit-image-set(`, `image(`, `src(`, `cross-fade(`, `element(`) kept a style that made the viewer's browser fetch an attacker's URL. A new `Support\SvgCssGuard` tokenises a value as a browser does, then allow-lists it: `url()` survives only for a same-document fragment, other functions only from a short list of inert ones (colour, `var`, maths, transform, easing), and no at-rule survives. The check covers the `style` attribute, `<style>` element text, and the CSS-valued presentation attributes (`fill`, `stroke`, `filter`, `clip-path`, `mask`, `marker-*`, and others). `url(#gradient)` is unaffected. Across all 135,112 pack SVGs, no sanitised output changed. `RENDER_PIPELINE_VERSION` is now 3, so an entry cached before the fix is not served. `tests/Unit/SvgCssUrlGuardTest.php`.
- **The sanitiser has a byte cap and an element cap** (S2). Before, a 5 MB illustration with about 374k nodes took 9.5 s to sanitise inside a request. Now `svg.max_bytes` (`ICHAVA_SVG_MAX_BYTES`, default 4,500,000) is checked before parsing, and `svg.max_elements` (`ICHAVA_SVG_MAX_ELEMENTS`, default 30,000) is checked during the walk. Either refuses the file with an `IchavaException` and logs `svg.limit_exceeded`. Both values match react-icon-browser and icon-sets-sync. The serve path now also checks the kind's `max_file_size` before reading the file, where before it read the file without checking. `tests/Unit/SvgSanitiserCapsTest.php`, `tests/Feature/SvgServedSizeCapTest.php`.
- **Processing instructions and CDATA no longer pass through the sanitiser** (S5, S10). A processing instruction inside the root (`xml-stylesheet` names an external sheet) is stripped. A CDATA section becomes ordinary text, escaped on output, because parsers disagree about CDATA inside `<title>`: parse5 builds elements from it where Chromium does not. `tests/Unit/SvgNodeTypesTest.php`.
- **The version check connects to the address it validated** (S8). The SSRF guard resolved the host and the HTTP client resolved it again, leaving a DNS-rebinding window. The validated addresses are now pinned with curl's `CURLOPT_RESOLVE`. `tests/Unit/UpdateCheckerDnsPinTest.php`.
- **Every workflow's top-level token is read-only** (S9). `release.yml` granted `contents: write` to the whole workflow; it now defaults to `contents: read` and grants the write to the one job that publishes the release. The other five workflows already declared `contents: read`, or `{}` for release-please, which uses only its app token. `tests/Unit/WorkflowPermissionsTest.php` fails when a workflow has no top-level `permissions:` or grants a write there.

## [Archived history]

> The first sections below are the 0.1.x releases folded into 0.1.0 (v0.1.0 to v0.1.3, 2026-10-23 to 2026-10-27); their tags and GitHub releases are removed
> by the single-commit publication. After them come the sections from before the 2026-10-23 re-base.
> Both are reproduced verbatim, one heading level down.
>
> Versioning was re-based to 0.1.0 on 2026-10-23. The tags and GitHub releases below were removed;
> every commit they pointed at was on `main`
> until the single-commit publication. Sections reproduced verbatim, one heading level down.

### [0.1.3] - 2026-10-27

#### Fixed

- **`icon_path` resolves.** It was assembled from the primary terms as `package::category/name:variant`, and the registry refuses a `:` in an icon name, so every icon with a variant (all of tabler) carried a path that threw when pasted into `ichava()` or `<x-ichava::icon>`; a pack nested deeper than one folder (bundled's `iconpark/...`) also lost the folders between its category and its name. It is now built from the stored file path, the way the registry keys icons: `files/outline/home.svg` becomes `ichava/icon-sets-tabler::outline/home`. Icons with no variant and one folder keep the same path. `Icon::registryKey()` is the shared rule.
- **Each `ichava()` call starts from a clean renderer.** `Ichava` is a singleton and handed out the one renderer it was built with, so a call inherited the previous call's classes and attributes: `ichava('x')` after `ichava('y')->class('big')` rendered `big`. `Ichava::render()` now clones a renderer that is never mutated.
- **`ichava($name, $attributes)` applies the attributes.** The helper took one argument, so the second was dropped without an error, and the icon browser's own Helper snippet used that form. The helper and `Ichava::render()` now take an optional attributes array, passed to `->attributes()`.
- **The browser service's Blade snippets render.** `IconBrowserService::generateBladeComponent($icon, false)`, the `blade_generic` every Inertia page sends, was `<x-ichava-icon name="icon-sets-tabler:filled/ad-circle">`: a tag nothing registers, holding a reference without `vendor/package` that the registry refuses. It is now `<x-ichava::icon name="ichava/icon-sets-tabler::filled/ad-circle">`. The clean form (`blade_clean`) is now the pack's own tag when the pack registered one, read from Blade's live alias map: `<x-icon-sets-tabler-icon name="ad-circle" category="filled">`, with the folders in `category` because the pack component reads a name containing a slash as a full path. A pack without a tag keeps `<x-ichava::icon>`. Both methods and `generateHelperCode()` take an optional class, and `packComponentTag()` is public. `fullIconPath()` now uses `Icon::registryKey()`, so the two path rules cannot drift.
- **Near-black emoji follow the text colour when `monochrome_to_current_color` is on.** The pass matched only pure black, but Twemoji draws its black glyphs in #292F33 and #31373D, so the heavy dollar sign stayed near-black on a dark page. A single-colour icon painted in a near-black neutral grey (every channel at most 0x40 and within 0x18 of the others) now counts as black; dark colours with a hue are left alone. Same rule as react-icon-browser's `monochrome.ts`, so both catalogs paint an icon the same way. The flag's fingerprint marker becomes `monochrome-current-color-2`, so hosts with the flag on drop icons cached under the old rule; hosts with it off keep their cache. `tests/Unit/SvgMonochromeCurrentColorTest.php` covers both directions.

`tests/Feature/IconPathResolvesTest.php` covers these, and seeds the test pack to check that every `icon_path` resolves in the registry and renders through `<x-ichava::icon>`. It also renders every snippet the browser service hands out, a pack tag included, through Blade.

#### Deprecated

- **`IconBrowserService::shortIconRef()`**, which only the broken generic snippet used. It still works unchanged; use `fullIconPath()`. Removable no earlier than 0.2.0.

### [0.1.2] - 2026-10-26

#### Added

- **Icon aliases: an old icon name can resolve to an icon kept under another name.** A pack ships them as `aliases.json` beside `config.json` (old path => kept path, within the pack), or a provider calls `IconRegistry::alias($set, $map)`; `IconRegistry::aliases($set)` reads them back. `IconRegistry::render()` and `has()`, and so `<x-ichava::icon>` and the `ichava()` helper, follow an alias only after the requested name misses, so an alias never shadows a real icon. Dot and slash form are one name. An alias that names itself or another alias, and an `aliases.json` that is not a JSON object, throw `IchavaException` at registration; unregistering a set drops its aliases. This lets a pack merge byte-identical duplicate icons without breaking a name anyone uses. Additive: a pack without `aliases.json` behaves as before. `tests/Feature/IconAliasTest.php` asserts each old name renders byte-for-byte what the kept name renders; with the lookup removed from `render()`, four of its sixteen tests fail.

#### Changed

- **`IconSetVariantInterface::getPath()` may return `null`.** Its return type widens from `string` to `?string`, for a variant or category with no directory of its own, such as `icon-sets-bundled`'s categories, which group whole sets. Every existing implementation that returns `string` still satisfies the interface, because a narrower return type is covariant, so no pack has to change; a caller of `getPath()` through the interface must now handle `null`. Nothing in core calls it. `tests/Unit/VariantPathContractTest.php` declares one enum returning a path and one returning `null`, and asserts the interface's return type.

### [0.1.1] - 2026-10-26

#### Changed

- **The SVG policy's comments describe the corpus, not named packs.** Six `_comment` and `_count_note` strings in `resources/security/svg-policy.json` cited per-pack icon counts for two packs that are now private. They now give corpus-wide counts and refer to "a proprietary icon set" where the detail matters. Only underscore-prefixed comment keys changed: with those removed, the JSON is identical to the previous release, so every runtime enforces the same policy. The copies in icon-sets-sync and react-icon-browser are re-synced to the new digest (`56e8145b2cd87c7990cecf6816de5e062cb771d6eccd5249349c6c102c56e70d`).
- **Source comments use public packs as examples.** `IconComponent`'s usage examples and the `getIconSet()`, `getVendorPackage()` and `buildIconPath()` docblocks, `IchavaPackageInterface::getIconSetName()`, and the counts in `Icon`, `NormalisesSvgSizing`, `NamespacesSvgIds` and `SvgPolicy` named two packs that are now private. They now name `icon-sets-tabler` and `icon-sets-flag` paths that exist (`outline/home`, `4x3/gb`). Comments only; no code changes.
- **The installation guide's pack table matches `icon-sets.json`.** It read tabler 6,184 and emoji "engine wiring only, assets pending"; the synced snapshot says 6,238 and 10,567, and the rows are now generated from it. `tests/Unit/InstallationPackTableTest.php` compares every row's package, count and repository with `icon-sets.json` and checks that the row count matches, so the next sync that moves a count fails it until the doc follows. It failed on `main` first.
- **The `title` archetype fixture is synthetic, and the public docs stop pointing at the private packs.** `tests/fixtures/archetypes/title.svg` was a copy of `icon-sets-bundled`'s `clarity-icons/menu-line.svg`; bundled is private since 2026-10-26 and not redistributable, so it is replaced with a hand-drawn SVG carrying the same constructs (root `fill="currentColor"`, `xmlns:xlink`, `version`, `preserveAspectRatio`, a 36x36 viewBox, a `<title>`, classed `<path>`s and a transparent hit-area `<rect>`), recorded as `synthetic` in `manifest.json` as #122 did for `gradient` and `inline-style`. Removing `title` from the policy's allowed tags fails its test, as it did with the old fixture. The architecture diagrams, installation guide, Blade components page, icon path format, and the pack and seeding recipes no longer name `icon-sets-bundled` or `icon-sets-metronic`; the pack-docs links point at `icon-sets-flag` and `icon-sets-emoji` instead. Test and docs only; nothing shipped changes.
- **Docs mark `ichava/icon-browser` as a licensed add-on.** It went private and proprietary when it took the react-icon-browser UI, which contains Untitled UI PRO components. Getting started, installation and the architecture diagram say so, and the diagram no longer describes its front end as a Vue/Vite SPA. Core itself is unchanged and stays usable headless.
- **Two archetype test fixtures are now synthetic.** `tests/fixtures/archetypes/gradient.svg` and `inline-style.svg` were copies of Metronic icons, which are proprietary artwork and cannot ship in a public repository. Both are replaced with hand-drawn SVGs that keep the constructs each archetype exists to exercise: gradients with stops reached through `url(#id)` plus a clip path, and an Illustrator-style export whose only paint is `style="fill:..."`. `manifest.json` records them as `synthetic` with no upstream source. The gradient test also asserts that every `url(#id)` still resolves after id namespacing, which it did not check before. Test-only; nothing shipped changes.

#### Added

- **Releases are prepared by release-please.** A *Release Please* workflow reads the Conventional Commit log, keeps one release pull request open that bumps `.release-please-manifest.json`, and tags the release when that pull request merges; the tag starts `release.yml` as before. On 0.x a breaking change bumps the minor and everything else bumps the patch. The minor moves in lockstep with the other coupled ichava packages: a breaking change anywhere in the family reaches every coupled repository as a `Release-As: 0.N.0` footer, so `^0.N` means the same line everywhere. Release notes stay hand-written: release-please is set to `skip-changelog`, and the workflow closes this `[Unreleased]` section under the new version on the release branch, failing if it is empty. It runs on `workflow_dispatch`, a weekly schedule, and the merge of a release pull request, so the only `push` trigger is still the tag. The pull request and the tag are made with a per-run Refresh Bot token, because ones made with `GITHUB_TOKEN` start no workflows. `release.yml` gains a `workflow_dispatch` recovery path for a tag push that started nothing; its first step refuses any ref that is not a `vX.Y.Z` tag.

#### Fixed

- **Icons one directory deeper than the first resolve again.** `IconRegistry::fromDirectory()` and `ConfigurationService` looked for `variants` and `categories` at the top level of `config.json`, but every pack, the scaffolder's stub and `JsonConfigConstants` keep them under `metadata.data`. No pack got category support, so `IconSetBuilder` dropped the middle segment of a three-segment path and looked up `ichava/icon-sets-emoji::twemoji/smileys-emotion/<name>` as `files/twemoji/<name>.svg`. That broke all 10,567 `icon-sets-emoji` icons and the 15,393 `icon-sets-bundled` icons in sub-directories; tabler, flag and metronic use two-segment paths and were unaffected. Both classes now read `metadata.data.*` through `Support\PackConfigData`, falling back to the top-level keys, so a config written against the old lookup still works. `tests/Feature/PackConfigShapeTest.php` registers a fixture pack of each shape and failed on `main`.
- **`0` is a valid icon name and path segment.** `PathResolver` refused `fontawesome/solid/0` because it tested `empty(trim($name))`, and `empty('0')` is true. The name and segment checks, path building in `PathResolver`, `IconSetBuilder` and the `<x-ichava::icon>` component, the manifest key, the deferred-sprite id, `Icon::findByName()` and the watcher's category and keyword extraction now compare against `''` instead of relying on truthiness. Covered for `0` and `00` in `PathResolverTest` and `PackConfigShapeTest`.
- **The release pull request is found in the same run that opens it.** The step that hands the release branch to the changelog close asked `gh pr list --label 'autorelease: pending'`, which goes through GitHub's search index; on the first live run (js-motion#30) the index had not caught up with the pull request opened seconds earlier, so the close was skipped and a second dispatch was needed. It now takes the branch from release-please's own `pr` output, and only when the action reports nothing (the pull request was already current) falls back to the open pull requests, matched by the `release-please--branches--main` prefix rather than the label.

### [0.1.0] - 2026-10-23

Versioning re-based to 0.1.0. This release contains everything previously tagged v0.1.0 through v0.4.2 (2026-08-31 to 2026-09-26) plus the changes below. Those tags and their GitHub releases were removed; every commit they pointed at is on `main`, and their sections are kept under *Archived pre-reset history*.

#### Changed


#### Added

- **Opt-in `ichava.ichava-core.svg.monochrome_to_current_color`** (env `ICHAVA_SVG_MONOCHROME_TO_CURRENT_COLOR`,
  default `false`). When on, a monochrome icon whose paint is hardcoded black (`#000`, `#000000`, `black`,
  `rgb(0,0,0)`, in attributes or a `style` attribute) is served with `currentColor`, so it stays visible in
  dark mode. Icons with any other colour, a gradient or pattern, or a `<style>` element are untouched. The
  flag is part of the render fingerprint, so enabling it re-keys the icon cache without bumping
  `ICHAVA_CACHE_VERSION`; a published config needs the key added.

#### Changed

- **References follow the repository renames.** `ichava/maintainer-toolkit` is now `ichava/icon-sets-sync`, `ichava/motion` is `ichava/js-motion` and `ichava/react-browser` is `ichava/react-icon-browser`. GitHub redirects the old names, but redirects are not permanent.
- **The daily icon-set catalogue sync opens its pull request as the Refresh Bot GitHub App.** A pull
  request opened with the workflow's own `GITHUB_TOKEN` starts no CI, so `main`'s required checks never
  reported on it, and the organisation no longer lets Actions open pull requests. The workflow's own token
  now only reads.
- **`buildIconTree()` returns a different shape, and so does the REST `/tree` endpoint.**
  Since #104 each pack is `{pack, label, count, icon_count, category_count, cats: [{name,
  label, count, sub?}]}`, replacing `{id, type, name, title, description, icon_count,
  expanded, children}`, and an empty catalogue returns `[]` rather than
  `{tree: [], empty: true}`. The Inertia UI already reads the new shape; a REST client
  built against the old one needs updating.

- **The last hand-rolled console output moved onto the shared builders.**
  - Every `--force` check reads `forced()` from laranail/console's `ConfirmsDestructiveActions`. So
    does install's reinstall prompt, which is now `confirmDestructive()`. The two install prompts
    that are not destructive keep their default of yes.
  - `IconTermsSeeder`'s eight English lines are translated (`commands.seeder.terms.*`), and its
    per-package status lines render through `StatusLine`.
  - Badges that show a domain value use `StatusBadge::fromMap(..., valueAsLabel: true)`.
  - `job-status` colours its progress `Gauge` by the run's status, using console `^0.1.3`'s
    `Gauge::status()`.

- **Requires `laranail/db-tools ^0.1.1` and `laranail/package-tools ^0.1.1`.** Nothing in the
  estate is on Packagist, so every consumer lists both as VCS repositories. Composer reads
  `repositories` from the root package only, so without them core does not resolve.
- **Fuzzy search is built on db-tools' portable LIKE macros** (`whereLiteralLike`,
  `whereJsonArrayLiteralLike`). The `!` escape and the `json` vs `jsonb` rule are now owned there and
  tested against PostgreSQL, MySQL, MariaDB and SQLite. Core registers the macros itself too, so a
  host with package discovery turned off keeps search working.
- **Seeding runs through package-tools' `ChunkedBatchDispatcher`.** Chunking, the batch and its
  serialization-safe callbacks, the synchronous fallback and draining the queue are no longer
  hand-rolled. `seed()` and `seedSync()` keep their signatures and return shapes.
- **The seeder's console output is translated** (`commands.seeder.*`). Its settings table is a
  `MetricTable`, and per-package statuses are `StatusBadge`s.

- **The Artisan commands' output is built on laranail/console's status vocabulary.** Status
  cells, checklists and statistics tables come from its `Status` enum, `StatusBadge`, `CheckList`
  and `MetricTable` instead of hand-written `<fg=...>` markup and emoji strings, so glyphs,
  colours and labels are defined once for the family. Visible differences: success and failure
  lines read `✓` / `✗` rather than `✅` / `❌`; job states read `◉ Processing` / `✗ Failed`;
  `info status` prints a checklist (`✓ Migrations: OK`) rather than a Check/Status table, and
  `System Ready: Yes`/`No` rather than `YES`/`NO`; `cache stats` reads `✗ No` / `⚠ Yes`.
  Byte sizes and durations go through `FileSize` and `TimeFormat`, and progress through `Gauge`.
- **Every user-facing string the commands print or ask is translated**, under
  `ichava/ichava-core::commands.*` -- including Laravel Prompts' intros, outros, notes, table
  headers and the `label:`, `hint:`, `placeholder:`, `yes:` and `no:` of every prompt. Command
  `$description`s stay English, as before.
- **Hints that name another command derive the name from its registration.** A new
  `Support\CommandName::of(DatabaseCommand::class)` returns the name Artisan holds the command
  under, so a rename can no longer leave a hint -- or `install`'s nested calls -- pointing at a
  name that does not exist.
- **`database stats` and `info stats` share one statistics table**, so `info stats` now also
  shows Term Relationships, which its service already returned.

#### Removed

- **The folder-tree scanner in `IconBrowserService`.** Since #104 the tree reads the
  database taxonomy, which left five private helpers with no caller: `getPackageConfig`,
  `scanFolderTree`, `countSvgFilesRecursive`, `countSvgFilesInDirectory` and
  `countIconsInFolder` (the last two had none before #104 either). They are parked in
  `.parked/Services/IconBrowserServiceMethods.php`, with the test that exercised
  `scanFolderTree` by reflection. All were private, so no public API changes.

- **Parked, not deleted:** `JobProgressTracker`, the `CacheDriver` enum,
  `IchavaSeeder::getStatus()`, `cancel()` and `displayJobInstructions()`, `Helpers::sanitizePath()`
  and the `ICHAVA_PGSQL_*` constants, `PathResolver::resolveConfigOrDefault()` and `ensureFile()`,
  `InformationService::formatFileSize()`, and `DatabaseOperationsService::countIconsInDirectory()`.
  Each had no caller in core or in any other ichava package. They moved verbatim to `.parked/`, with
  the tests that covered only them, and `.parked/README.md` records the measurements.

- **Fifteen protected `BaseCommand` helpers nothing called were parked**, moved verbatim to
  `.parked/Commands/BaseCommandHelpers.php` (not autoloaded, not shipped): `displayBoxedHeader`,
  `displayWarning`, `displayOutro`, `displayTable`, `displayKeyValue(s)`, `displayStatusRow`,
  `confirmDestructive`, `confirmOperation`, `withSpinner`, `withProgress`, `displayDivider`,
  `outputIfNotQuiet`, `outputIfVerbose` and `tryWithSpinner`. `.parked/README.md` records the
  caller count behind each. `confirmDestructive()` is now laranail/console's, with a different
  signature (`string $question, ?string $hint`).
- **`BaseCommand::formatBytes()`, `formatDuration()`, `formatMs()`, `createProgressBar()`,
  `askSelect()`, `displayHeader()`, `getRelativePath()` and its duplicate `isVerbose()` are
  gone**; use laranail/console's `FileSize`, `TimeFormat` and `Gauge` for the first four. A
  command extending `BaseCommand` outside this package that called one of them must switch.

#### Fixed

- **`bin/sync-icon-sets.php` records only a `vX.Y.Z` tag as a pack's latest version.** It took the first entry of `GET /repos/{r}/tags?per_page=1`, an order GitHub does not document, so a Go alias (`src/v0.1.0`), an archive or work-in-progress tag, or a lower version listed first would have been written into `icon-sets.json`. It now reads up to 100 tags and keeps the highest plain `vX.Y.Z` by semver, skipping pre-releases. `tests/Unit/SyncIconSetsLatestTagTest.php` covers it, and the script runs its `main()` only when executed directly so the selection can be tested.
- **A pack whose asset directory is missing no longer crashes the icon watcher.** `IconWatcherService::scanDiskIcons()` caught only `IchavaException`, but `File::allFiles()` throws Symfony's `DirectoryNotFoundException` for a missing directory, so the scan failed. It now returns no icons and logs the warning "Icon directory not found" with the package and path. `symfony/finder` is now a direct requirement, because core imports its exception class (it was already installed through `illuminate/filesystem`).
- **Registering the same icon set twice in one request no longer throws.** `registerIconSet()` returned
  the result of `RegistrationConfig::markRegistered()`, which returned `void`, so the second call handed
  `null` to a method declared to return `RegistrationConfig` and raised a `TypeError`. `markRegistered()`
  now returns the config.
- **Three error paths logged instead of crashing.** `IchavaLogger::error()` takes the exception second,
  and the missing-migration-directory path in `DatabaseOperationsService`, the unscannable-directory path
  in `IconWatcherService` and the failed-invalidation path in `InvalidateIconCache` passed their context
  array there, so each threw a `TypeError` while reporting the failure it had handled.

- **The daily icon-set sync opened a pull request every day with nothing in it.** `bin/sync-icon-sets.php`
  stamped `synced_at` on every run, so an unchanged catalogue still produced a one-line diff (#108 was
  exactly that). It now leaves `icon-sets.json` alone unless the catalogue itself changed, and
  `synced_at` records when it last did.
- **The browser tree listed every variant under every category.** The tree read from the
  database since #104 gave each category the pack's full variant list, with pack-wide counts,
  so a category showed variants none of its icons carried. Variants are now counted per
  category, over icons carrying both terms. `IconBrowserTreeTest` pins category counts,
  per-category variants, the collapsed level for tabler-shaped packs, and the invalidation
  #104 added; none of them had a test.

- **The browser's category tree and package counts come from the database.**
  `buildIconTree()` walked each pack's `base_path` on disk, so the tree described
  the *directory layout* rather than the taxonomy: every pack stores its icons
  under a literal `files/` folder, so the top level read `files` and the real
  categories sat one level below it. It now reads `ichava_icon_terms` and
  `ichava_icon_termables` -- the same taxonomy the category and variant filters
  filter on, so the tree and the facets cannot disagree.

  Counts were wrong for the same reason. The scanner counted a folder
  recursively *and* added its children's counts on top, so every pack reported
  twice its icons (47 read as 94, 6202 as 12404), and a pack whose files were
  missing from disk disappeared from the browser entirely even with its icons
  seeded. Both the tree and `getFilters()`'s package counts are now `COUNT(*)`
  over `ichava_icons`, so they read what is seeded. Pack labels and
  descriptions still come from each pack's `config.json`, as before.

- **A pack installed after the first page load appeared in the browser.**
  `browser.filters`, `browser.tree` and `browser.statistics` are summarised icon
  and taxonomy reads, but were absent from the invalidation list in
  `InvalidateIconCache`, so they outlived every invalidation. They are forgotten
  by name now, through a new `IconCacheService::forgetMany()`.

  `flushPrefix()` could not have helped: it globbed for `md5($prefix)`, while
  `buildKey()` writes `<prefix>:<version>:<md5>` and the file store names each
  file after the digest of the whole key, so the prefix is not recoverable from
  the filename. It silently cleared nothing on the file driver. It is unchanged
  and still does; callers that know what they depend on must name their keys.

- **Two packs with the same relative icon path no longer overwrite each other.**
  `ichava_icons.path` is stored relative to each pack's base directory, so every
  pack laid out as `files/<category>/<name>.svg` produces the same strings. The
  table was unique on `path` alone and `SeedIconsJob` upserted on it with
  `package` in the update list. Seeding a second pack with a shared path
  therefore did not insert a row: it rewrote the first pack's row to belong to
  the second, and the first pack lost that icon with nothing reported.

  A new migration replaces `unique_icon_path` with `uniq_icons_package_path` on
  `(package, path)`, and the upsert now uses that pair as its conflict key and
  no longer updates `package`. At `utf8mb4` the composite key is 2800 bytes,
  inside InnoDB's 3072-byte limit. Rolling the migration back fails if two
  packages already share a path, because that is the data it exists to allow.

- **`job-status` shows seeding progress.** It read `JobProgressTracker`, whose writers were never
  called, so it reported "no progress" for every seed. Seeding now writes package-tools'
  `SeederRunTracker` under `IchavaSeeder::trackingKey()`, counted in icons, and `job-status` reads
  that.
- **The database size is reported on every driver.** It was `pg_total_relation_size()` hard-wired,
  and it was written twice, with the second copy overwriting the first. So MySQL, MariaDB and SQLite
  always showed `N/A`. db-tools' `TableStatistics` now answers for each driver.
- **The seeding job suspends the search trigger outside its write transaction.** On PostgreSQL, a
  failed `ALTER TABLE` (not the table owner, or a missing trigger) aborts the transaction it runs in,
  and that would have lost the whole chunk. The trigger is restored in `finally`, and search text is
  rebuilt only when the trigger was actually suspended. The hand-written `ON CONFLICT` branch is gone,
  because `insertOrIgnore()` already emits it, chunked under the bind-parameter cap.
- **The registry's SVG count uses `CountSvgFiles`.** `IconRegistry` kept its own copy, which caught
  `Exception` where the action had been fixed to catch `Throwable`.
- **`IconBrowserService` works without the browser package's routes.** Every tile's `svg_url` was
  built from `ichava.api.icons.svg`, a route `ichava/browser` owns and may never register, so the
  service threw a `RouteNotFoundException` instead of rendering. It now asks `Route::has()` first and
  leaves the URL `null`; the Inertia pages already carry `svg_content`, so the tiles render either
  way. `getPackages()`, `getCategories()` and `getVariants()` also return their package, category and
  variant maps as arrays, not `Collection`s.

- **`--force` now skips destructive confirmations instead of prompting and then ignoring the
  answer.** `database migrate --fresh`, `seed --fresh`, `unseed`, `unseed --package`, `refresh`
  and `job-status --clear` asked their confirmation even under `--force`, and then proceeded
  when the answer was "no", because the guard read `! $confirmed && ! force`. All six, and
  `truncate`, now go through laranail/console's `confirmDestructive()`: `--force` answers yes
  without prompting, and a declined prompt cancels with exit code 0.
- **A caught failure no longer prints its stack trace at `-v`.** `tryExecute()` printed the
  whole trace at `-v`; traces can carry call arguments such as credentials or tokens. It now
  renders through laranail/console's `ExceptionRenderer`: the message always, the file and line
  from `-v`, the trace only from `-vvv`.
- **`cache clear`, `clear --package`, `refresh` and `generate` work.** All four called
  `IconCacheService` methods that never existed (`forgetPattern()`, `generateProductionCache()`)
  and failed on every run. `clear` now retires the discovery caches through their generation
  counter, clears each registered pack's SVG-count cache and the watcher fingerprints, and lists
  what it cleared at `-v`; `clear --package` does the same for one pack and fails on an
  unregistered one; `generate` warms the discovery caches and writes the icon manifest, and
  honours `--path`. Rendered-SVG caches are not flushed -- that would empty the host's whole
  store -- and are abandoned by bumping `ichava.core.cache.version`, as before.
- **`database migrate --fresh` recreates the tables it drops.** The drop left this package's
  rows in the host's `migrations` table, so the re-run reported "Nothing to migrate", the
  tables stayed gone and the command still reported success. The package's own rows are now
  forgotten between the drop and the re-run (the host's migration history is untouched), and
  success requires the tables to exist afterwards.
- **A second `watch` run no longer fails on the unique index.** The watcher keyed icons found on
  disk by absolute path and icons in the database by their stored, relative path, so none ever
  matched: every scan after the first re-inserted every icon. Disk icons are keyed by the stored
  path now, so an unchanged tree reports no changes and a changed file is updated in place.
- **Declining to overwrite a stale manifest exits 0.** `cache manifest` returned `FAILURE` when
  the overwrite prompt was declined, unlike every other cancellation, which a script or CI step
  read as an error.
- **`check-updates --format=json` prints only JSON.** The intro and outro framed the document, so
  stdout could not be handed to a JSON parser as-is. Under `--format=json` the command now
  prints the array and nothing else -- `[]` when no pack is registered -- and `--fail-on-stale`
  still sets the exit code.
- **`database migrate` shows its own result again.** Running migrations goes through
  `Artisan::call('migrate')`, and the nested command re-pointed Laravel Prompts at its own
  buffered output without restoring it, so the success outro -- and, for `--fresh`, the dropped
  tables -- were printed into a buffer nobody read. The command now takes Prompts back after the
  nested call; `install` does the same around the commands it calls.

#### Tests

- **The English ratchet sees seeder output.** It matched `$this->helper('literal'` only, so
  `$this->command->helper(` and `IconTermsSeeder`'s own `$this->output(` went uncounted. That is how
  eight English lines sat under a ceiling of 0. A literal now counts only when it reads as English
  once markup and interpolations are stripped.

- **`SeedIconsJobDatabaseTest`** checks what seeding leaves in the database. Category attachments
  are created, a re-seed does not duplicate them, progress is recorded, and on PostgreSQL the search
  trigger is live again and every icon has search text. Nothing tested this job's database effects
  before.

- **Characterization tests for all eight Artisan commands** (97 tests, `tests/Feature/Commands/`)
  pin today's output, prompts and exit codes before the console refactor, so every intended
  wording or behaviour change shows up as a test diff. They run through Symfony's `CommandTester`
  (`tests/Support/RunsCommandsForCharacterization.php`), because `expectsOutputToContain()` matches
  one write at a time and Laravel Prompts renders a whole table in one write.

  They also pinned defects, marked `characterization:` in the tests, for the refactor to fix --
  all fixed above:
  - Five `database` actions and `job-status --clear` prompt even under `--force`, and then
    proceed when the answer is "no".
  - `tryExecute` prints stack traces at `-v`.
  - `cache clear`, `clear --package`, `refresh` and `generate` call methods that do not exist on
    `IconCacheService`.
  - `database migrate --fresh` drops the tables and does not recreate them.
  - A second `watch` run fails on the unique index.
- **The hardcoded-English ratchet sees Laravel Prompts.** `CoreTranslationsTest` counted only
  `$this->helper('literal')`, and so reported 38 literals in `src/Commands` while the real count
  was 225. It now also counts literal first arguments to imported Prompts functions and literal
  `label:`/`hint:`/`placeholder:`/`yes:`/`no:` arguments, per file, across `src/Commands` and
  `src/Support/Seeder`. `src/Commands` is at 0; the seeder is pinned at 12 for a later pass.

### [0.4.2] - 2026-09-26

#### Changed

- **`SECURITY.md` removed; the organization policy serves this repository now.**
  The file was byte-identical across six ichava repositories and held nothing
  specific to any of them. It was promoted into `ichava/.github` first, so the
  policy improved before any copy was removed rather than after, and GitHub
  serves that default on `/security/policy` for every repository without its
  own. The two channels and the 48-hour acknowledgement are unchanged.

- **The README's security link moved with it.** A relative
  `[SECURITY.md](SECURITY.md)` is a path into this repository's file tree, and
  the cascade does not put a file there -- it answers the policy page and
  nothing else. Left alone the link would have become a 404 the moment the file
  went, so it now points at `/security/policy` directly. `composer.json` and the
  issue-template link already did.

### [0.4.1] - 2026-09-22

#### Changed

- **Dead links to the deleted `ichava/documentation` repository removed.** That repository no
  longer exists, so every cross-reference to it resolved to a 404. The reporting channels in
  `SECURITY.md` were already stated inline and are unchanged; the Code of Conduct now cites the
  Contributor Covenant directly. Historical mentions in this changelog are left as written.

#### Fixed

- **`branch-alias` named the 0.3 series while `main` was already on 0.4.**
  `extra.branch-alias.dev-main` read `0.3.x-dev`. The convention is that it moves in the change
  that *starts* a series rather than when the release ships, so closing `0.4.0` left it a
  version behind.

  It resolved either way, which is exactly the problem. Every consumer now allows `^0.4` **and**
  `^0.3`, so a path or VCS consumer tracking `dev-main` was handed 0.4-series code wearing a 0.3
  label and nothing objected. The first consumer to drop its `^0.3` arm would have met it as a
  resolution failure naming `ichava/core`, which is the wrong package to go looking at.

### [0.4.0] - 2026-09-21

#### Added

- **Every resource type a pack ships is registered, not just translations.**
  `Support\ServiceProvider::newPackage()` hand-rolled a directory check for
  translations alone. Written as a special case it did not generalise, which is
  why views and configs were never covered. `package-tools` already ships
  `loadAllResources()` for exactly this and handles six resource types, so core
  calls that rather than growing a second and a third conditional.

  Two things make the substitution non-obvious and both are pinned by tests:
  the base path has to be primed first, because `Package::$basePath` is empty
  until `registerPackage()` calls `setPathFrom()` on the line *after*
  `newPackage()` returns.

- **Core has its own translations, and a gate that keeps them honest.** It
  shipped no `resources/lang` at all and printed English from string literals.
  The directory now exists, is registered, and one command is migrated end to
  end.

  Core extends `PackageServiceProvider` directly, so it does **not** inherit the
  default-on registration `Support\ServiceProvider` gives the packs -- it calls
  `hasTranslations()` itself, with a comment saying why, because that asymmetry
  has already cost one defect class here.

  The durable part is the gate rather than the strings. A missing translation
  key does not throw in Laravel; it renders as the key. So the test sweeps
  `src/` for every `__('<ns>::…')` call site and fails on any key that hands
  itself back.

- **`php artisan about` reports the ecosystem and every installed pack.**
  `package-tools` has shipped `HasAbout` and `HasAboutSections` all along and
  nothing here called either, so an operator had no way to ask what was actually
  registered.

  Core contributes one section -- packs, total icons, cache driver and version,
  queue -- deliberately operational, because name, licence and homepage are
  `composer.json`'s job. Every pack gets its own section without asking, read
  from `IconRegistry` rather than a second reader: one pack in this estate
  shipped translations claiming MIT while its `config.json` said Commercial.

#### Changed

- **A prefix flush a mutation check showed was uncovered is gone.** The
  generation counter already changes the database search key, so
  `IconCacheService::flushPrefix()` was code no assertion reached. It also
  reached too far, clearing icon SVG caches and directory fingerprints the
  method has no business discarding.

- **The README is a slim pointer, and the pages the standard requires exist.**
  The capability table, requirements list and quick example are relocated rather
  than dropped -- into `architecture.md`, `installation.md` and a new
  `getting-started.md`. `release.md` is new.

  **Two badge claims were false and are gone rather than fixed.**
  `ichava/core` is 404 on `repo.packagist.org`, so the registry-version badge
  rendered as an "invalid" pill while asserting the package is installable.

- **Shared pack documentation moved into recipes.** Four of the five icon packs
  carried the same three sentences about the update checker with the upstream
  name swapped, and four the same CDN framing. Two recipes absorb the shared
  half. The CDN page documents how to read `upstream.cdn` from a pack's
  `config.json` rather than reproducing URLs, because packs reproducing them is
  what let a version drift.

- **The changelog guard fires on a changelog.** It lived in `code-quality.yml`,
  which carries `paths-ignore: '*.md'` so Pint and PHPStan skip
  documentation-only changes. That filter applies to the whole workflow, so a
  changelog-only pull request -- which is what every release is -- ran nothing.
  Measured on `#63`: **0 checks**. The job now has its own workflow triggered on
  `CHANGELOG.md`, in all eight repos that had it behind that filter.

- **The component namespace keeps a bare slug, deliberately.** `ichava` is a
  bare generic slug in Blade's flat class-component map, the same class of claim
  corrected for browser's view hints. Here it is intended: packs register
  short-name components under one shared ecosystem prefix. Recorded so it is not
  re-discovered as drift, or "fixed" by accident inside unrelated work. Comment
  only; the registered value is unchanged.

- **The deferral note carries its command and date.** Its counts were overtaken
  by the docs decentralisation -- moving pages into the packages raised the
  per-package count and left `ichava/documentation` holding zero, so the note
  pointed a reader at the one place with nothing to find. It is 112 lines across
  the eight package repos, and the note now says how that was measured.

- **Three test gaps closed, all additive.** The view assertion stopped at
  `View::exists()`, which answers the finder without compiling anything -- a
  template that resolves and then fails to compile satisfied it. The licence
  assertion could not fail for the reason it exists, because both fixture packs
  declared MIT; they now disagree. And a non-pgsql syntax guard asserted its own
  precondition, failing the PostgreSQL lane for asking a question that does not
  apply there -- a precondition that cannot hold on every lane is a skip, not an
  assertion.

- **`IconDiscoveryService` composes three extracted actions.** Its public
  surface is unchanged and no caller moves.

  | Action | Was |
  |---|---|
  | `Actions\DiscoverInstalledPackages` | `scanComposerLock()` |
  | `Actions\CountSvgFiles` | `countSvgFiles()` + `countDirectSvgFiles()` |
  | `Actions\BuildIconUsageSyntax` | `getIconSyntax()` |

  Each injects `Illuminate\Filesystem\Filesystem` rather than reaching for the
  `File::` facade, which is the part that makes them assertable: 14 new **unit**
  tests cover behaviour that previously needed the application, a cache and a
  database standing up to reach.

  That mattered. `getIconSyntax()` carried F-4.2 -- a key read with no
  null-coalesce, warning on every call -- for the whole life of the method,
  inside a 653-line class nobody had a reason to open.

  > **Measured honestly:** `(Cache|DB|File|Icon)::` in `src/Services/` went 148
  > to 144, and 21 to 17 in this class. That is **not** the material drop the
  > proposal set as its gate, and the remaining 17 sit in the folder-tree and
  > streaming methods, which this change did not touch. The extraction is real
  > -- 653 to 587 lines, 14 tests where there were none, one latent bug closed
  > -- but the coupling argument is not yet proven, and further extraction
  > should be justified on its own before it proceeds.

#### Fixed

- **Icon search ran the wrong query on three of four drivers, and clearing did
  not clear.** `IconDiscoveryService::executeSearchQuery()` hand-wrote raw
  full-text SQL -- `to_tsvector(…) @@ plainto_tsquery(…)` -- with no driver
  branch, so `searchIcons()` threw on SQLite, MySQL and MariaDB the moment the
  icons table existed. `Icon::scopeSearch()` has carried that decision and the
  portable `LIKE` fallback all along; the service bypassed the model and built
  its own. **The repair is a deletion** -- delegate to the scope, and have one
  query builder to be wrong in.

  The transform then called `$icon->getIconPath()`, declared on
  `IconDriverInterface` and never present on the model, so the database path
  threw on PostgreSQL too.

- **The PostgreSQL search clause referenced an alias nothing provided.** Every
  column in `buildComprehensiveSearchQuery()` read `i.name`, `i.id`,
  `i.package`, but nothing aliased the icons table to `i` -- `Icon::query()`
  emits `from "ichava_icons"`. Invalid SQL on the one driver it was written for.

  It survived because `scopeSearch()` had no caller in `src/`: the discovery
  service that should have used it hand-wrote its own query instead, leaving
  this branch unreachable. Removing that duplication is what first executed it.

- **A migrated command was still English, and the guard could not see it.** The
  literal guard watched `$this->` helpers only. That command does most of its
  talking through Laravel Prompts, which are free functions, so `intro()`,
  `outro()`, `note()`, `warning()` and both `table()` calls were invisible to
  it -- the file was reported clean while its summary table read
  `Metric | Count | Kept | Failed`.

  Eight sites migrated, sixteen keys added. The guard now also reads the file's
  own `use function Laravel\Prompts\x` imports, so importing a new prompt brings
  it under the guard instead of opening a hole.

- **Preference writes report whether they persisted.** `IconPreferenceService`
  took `IchavaSessionManager`, a final class that decides its own availability
  in its constructor. Under the default test harness it resolves the browser
  tier, so every write no-opped, every read returned the default, and any test
  asserting preference behaviour **passed vacuously**. The seam is now a
  `PreferenceStore` contract, bound to the same class in production and
  substitutable in a test -- which is what made the second finding testable at
  all: `set()` ignored whether the write landed.

- **Two SVG counters caught an exception they cannot receive.**
  `countSvgFiles()` and `countDirectSvgFiles()` wrapped their iterator in
  `catch (IchavaException $e)`. Neither `RecursiveDirectoryIterator` nor
  `scandir()` throws that -- an unreadable directory produces
  `UnexpectedValueException`, which extends `RuntimeException` exactly as
  `IchavaException` does and is therefore its **sibling**, not its subclass.

  The handler could not fire, so the failure it was written for escaped a method
  whose documented contract is to return `0`.

### [0.3.2] - 2026-09-21

#### Added

- **A test pinning the note to the validator.** It asserts the thrown message names the three
  fields a three-field set is missing, *and* that `_note` mentions every one of the six. So if
  the required set changes, the message changes, the test fails, and the note is corrected with
  it -- rather than prose and behaviour drifting apart again in silence, which is what happened
  here. Mutation-checked: restoring the old note fails it.


- **`ichava/icon-sets-emoji` in the install catalog.** `icon-sets.json` listed two of the five
  packs. Two of the missing three are deliberately private -- offering `icon-sets-bundled` or
  `icon-sets-metronic` would list packs most users cannot install -- but the emoji pack is
  public, and its 10,567 icons were undiscoverable through
  `ichava::ichava-core.install`, which reads this file and nothing else.

  Written in the generator's exact encoding (`JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES |
  JSON_UNESCAPED_UNICODE`, four-space indent) so the nightly sync appends rather than reflows.
  A first attempt with Python's two-space `json.dumps` produced a 47-insertion, 34-deletion diff
  for an eleven-line addition; this one is 13 insertions and no deletions.

  The snapshot fields are pinned to what the pack's own `config.json` declares, so the next sync
  is a no-op rather than an immediate correction.

#### Fixed

- **`database refresh` and `database truncate` threw on SQLite.**
  `dropTables()` and `truncateTables()` suppress foreign keys around a bulk
  operation, and chose the statement with a two-way branch -- PostgreSQL, or
  everything else:

  ```php
  if (Helpers::dbDriverIsPgSql()) {
      DB::statement('SET session_replication_role = replica');
  } else {
      DB::statement('SET FOREIGN_KEY_CHECKS=0');   // <- also SQLite
  }
  ```

  This package supports **four** drivers and they do not agree on any one
  statement. SQLite answers that one with:

  ```
  SQLSTATE[HY000]: General error: 1 near "SET": syntax error
  ```

  So `dropTables()`, `freshMigration()` and `truncateTables()` -- all reachable
  from `DatabaseCommand` -- failed on a documented supported driver, and the one
  this suite runs by default.

  Now a four-way `match`: `session_replication_role` for pgsql,
  `FOREIGN_KEY_CHECKS` for mysql and mariadb, `PRAGMA foreign_keys` for sqlite.
  An unrecognised driver is logged and left alone rather than guessed at --
  skipping the toggle risks a foreign-key error on a drop, while sending the
  wrong statement guarantees a syntax error on every one.

  **Why nothing caught it.** None of the three methods had a test. The CI matrix
  covers pgsql, mysql and mariadb -- every driver for which the `else` branch
  happened to be correct -- and the SQLite lane never called them. A branch is
  only as good as the narrowest lane that exercises it.

  `tests/Feature/ForeignKeyToggleTest.php` covers all four: two cases run
  against whatever `DB_CONNECTION` names, so CI exercises three of them, and a
  dataset asserts the statement chosen per driver so one machine can check all
  four without having them installed.

  **Mutation-checked:** routing sqlite back into the MySQL arm fails 5 tests
  with the original error.


- **`icon-sets.json`'s `_note` told you to do something that breaks the catalog.** It said to
  add a set by appending `key`/`package`/`repository` and letting the nightly sync fill the
  rest. `IconSetCatalogService` rejects any set missing `title`, `icon_count` or `variants`,
  treating an empty string or empty array as missing, so a set added that way makes
  `ichava::ichava-core.install` throw until the sync runs -- up to a day.

  Proven rather than reasoned about: a catalog holding one three-field set fails with
  `Set at index 0 is missing required fields: title, icon_count, variants`.

  The note now names all six required fields, says to take the values from the pack's own
  `config.json`, and records that the file must be written with `JSON_PRETTY_PRINT |
  JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE` -- it is generated, and any other encoding
  reflows the whole thing. It also stops calling the command `ichava:install`, a name `V59`
  retired.


- **The docblock examples taught three things that are no longer true**, and one that never was.
  These are the examples a pack author copies, so they are interface, not commentary.

  | Was | Is |
  |---|---|
  | `<x-tabler-icons-icon …>` | `<x-icon-sets-tabler-icon …>` |
  | `loadBladeComponent(TablerIconComponent::class, 'tabler-icons')` | `loadBladeComponent(IconComponent::class, 'icon-sets-tabler')` |
  | `class TablerIconComponent extends IconComponent` | `class IconComponent extends BaseIconComponent` |

  The class name is the one that was never right. **Class short names in this ecosystem are
  constants** — every pack ships `IconComponent`, `IconsServiceProvider`, `IconsConstants`, and
  only the namespace varies — so an example naming a class `TablerIconComponent` taught a pack
  author to break the convention the whole family relies on, before and after the rebrand.

- **`CONTRIBUTING.md`'s local-override snippet pointed at three paths that no longer exist.**
  `../../laranail/packager` is two renames stale (`packager` became `package-tools`, and the tree
  gained a `packages/` level), and `../ichava` was this package before it was `core`. Verified by
  resolving each path from a pack directory rather than by reading them:

  ```
  ../../laranail/packager                   missing
  ../../../laranail/packages/package-tools  exists
  ../ichava                                 missing
  ../core                                   exists
  ```

### [0.3.1] - 2026-09-21

#### Added

- **Icon packs now get their translations registered, by existing rather than by
  asking.** `laranail/package-tools` defaults `hasTranslations` to false, and no
  pack in this family ever called it -- so every `resources/lang` file shipped
  unreachable. That is why one pack could carry another pack's translations, and
  another could state a licence it does not hold, without a test going red.

  `Support\ServiceProvider::newPackage()` now switches it on when the package
  actually has a `resources/lang` directory. `newPackage()` rather than
  `packageRegistered()` on purpose: it runs before `configurePackage()`, so a
  pack can still opt out, and no pack overrides it -- whereas
  `packageRegistered()` is a documented extension point, and a child overriding
  it without `parent::` would silently lose its translations. That is the same
  quiet failure this change exists to end.

- **`IconRegistry` metadata carries localised strings and taxonomy labels.**
  `config.json` stays canonical; translations are an overlay on top. A pack's
  `labels` key exposes its `variants` / `categories` / `sets` display names,
  which `config.json` has no equivalent for, and groups a pack does not define
  are omitted.


- **`actionlint` runs on every pull request.** Nothing validated the workflow files at all:
  `release.yml` triggers only on `push: tags`, so a broken workflow was first observed as a
  release that refused to start — after the decision to release had been made.

  A YAML parse is not a substitute, and that is the sharp part. `yaml.safe_load` accepts a
  duplicate key and silently keeps the last one, so a double-applied patch that left
  `continue-on-error:` twice on a single step validated clean and would have failed only at tag
  time. `actionlint` rejects what Actions rejects.

  Checked against the defect rather than assumed: injecting that duplicate key, a typo'd step
  key, and an `if:` referencing a property that does not exist are all caught, while
  `yaml.safe_load` still parses the first of them without complaint.

#### Changed

- **One containment implementation instead of two.** `SvgDriver::loadFromLocal()`
  and `IconWatcherService::extractIconData()` each carried their own
  `realpath()` boundary check. Two copies of a security check drift, and the one
  that drifts is the one nobody is looking at. Both now use
  `Traits\ContainsFilePaths`.

  Behaviour is unchanged. Neutering the shared check fails 5 tests across both
  consumers, which is what makes the extraction real rather than cosmetic.

#### Fixed

- **The Blade-component conflict detector had never fired.**
  `IconRegistry::checkConflicts()` has three detectors; two worked. The third
  guarded on `$metadata['blade_component'] ?? null`, and **nothing in the
  codebase ever wrote that key** -- 4 reads, 0 writes -- so the guard read null
  every time and its whole branch was unreachable.

  That is the collision the global standard calls the headline risk: Blade keeps
  component aliases in a flat map, so a second package claiming one does not
  collide loudly, it silently replaces the first. The ecosystem had a detector
  for exactly that hazard and it had never run.

  `loadBladeComponent()` now reports the alias it registered to
  `IconRegistry::noteBladeComponent()`, and `fromDirectory()` surfaces it.

  **Recorded rather than derived, deliberately.** The alias comes from the short
  name a pack passes to `loadBladeComponent()` -- `'tabler-icons'` becomes
  `tabler-icons-icon` -- and no other piece of metadata carries that string. A
  derived value would agree with the real registration only by luck.

- **`IconDiscoveryService::getIconSyntax()` emitted a warning on every call.**
  The same absent key, read without a null-coalesce, so every invocation logged
  `Undefined array key "blade_component"` and the `component` usage hint was
  always null -- the discovery output never showed anyone how to use the Blade
  component it was describing.

- **The destructive default was the undiscoverable one.**
  `AutoUnseedOnUnregistration` reads
  `config('ichava.ichava-core.database.auto_unseed', true)`, so unseeding is on
  by default, but the key appeared nowhere in `config/ichava-core.php`. A
  consumer publishing the config found a switch for `auto_seed` -- which is off
  by default -- and none for this. Now shipped, with `ICHAVA_AUTO_UNSEED`.


- **Package titles and descriptions were read under a key nothing ever wrote.**
  Nine call sites in `IconBrowserService` and `IconDiscoveryService` read
  `$metadata['browser_metadata']['name' | 'description' | 'vendor']`.
  `IconRegistry` has never written a `browser_metadata` key -- 16 reads across
  this package and `ichava/browser`, **zero writes** -- so every one fell through
  its `??` default. Consumers got the package slug where a title belonged and an
  empty string where a description belonged.

  Nothing failed, because every read had a fallback that looked plausible. A
  fallback is only a safety net if something notices you are standing in it.

  The values were there the whole time, one level up: `IconRegistry` writes
  `name`, `description` and `vendor` at the top of its metadata array. The reads
  now use them.

  This is also what makes the translation overlay visible: with the right key
  read, a locale switch reaches consumers, since the registry applies
  translations on read.

  **Mutation-checked:** restoring `browser_metadata` fails the discovery
  assertion, which is the one that would have caught this originally.

  > `ichava/browser` has seven more of these reads and is fixed separately.


- **The overlay is applied when metadata is read, not when a pack registers.**
  Resolving it eagerly looked obvious and was wrong twice over:

  `fromDirectory()` runs from a pack's `bootingPackage()`, which `package-tools`
  fires **before** `bootPackageTranslations()`. A `trans()` call there does not
  merely miss -- `Translator::load()` caches the empty result under
  `$loaded[$namespace][$group][$locale]`, `isLoaded()` answers true from then
  on, and the namespace registered moments later is never consulted again. One
  premature lookup poisons that key for the rest of the request. The loader
  itself was fine throughout: `$loader->load('en', 'icons', $ns)` returned the
  data correctly while `__()` kept handing back the key.

  And the registry is a singleton built once at boot, while locale is
  per-request -- eager resolution would have served whichever locale was active
  during boot to every request afterwards.

  `tests/Feature/PackTranslationRegistrationTest.php` covers both. It reads the
  live translator (`Lang::getLoader()->namespaces()`) and the built `Package`,
  never provider source: grepping a provider proves how registration was
  written, not what the framework ended up holding -- and this mechanism turns
  on a default applied elsewhere, with no call at the call site to grep for.

  **Mutation-checked:** removing the default fails 5 of the 7; returning the
  overlay to registration time fails 3.


- **A failed SBOM download no longer takes the whole release down.** `release.yml` generates the
  SBOM before it publishes, and the Syft installer fetches its checksums from GitHub's
  release-asset CDN. On 2026-09-21 that answered `504` for about twenty minutes, failing the job
  four times *before* the publish step — so the tag existed with no release behind it, which is
  the drift the release table exists to catch, produced by the release machinery itself.

  Two changes. The step now retries once after 45 seconds, which covers a single transient `504`
  — the common case. And a second failure no longer fails the job: the release publishes without
  the asset and emits a `::warning::` naming the re-run.

  **The two failure states are not equally bad, and that asymmetry is the whole design.** A
  release missing an attachment is repaired by re-running this workflow, which re-attaches it. A
  tag with no release persists silently until a person notices. Preferring the recoverable one
  is worth the loss of "every release always carries an SBOM" as an absolute.

  `fail_on_unmatched_files: false` is now stated on the publish step. It is already the action's
  default, but the point of this change is that a missing SBOM must not fail the publish, so it
  should not rest on a default a future reader has to know.

#### Security

- **The icon watcher now enforces realpath containment, matching `SvgDriver`.**
  `IconWatcherService::extractIconData()` already refused a symlinked file and an oversized
  one, but nothing checked that the resolved path stayed inside the package's own base
  directory. `SvgDriver::loadFromLocal()` has done that all along, so the read path and the
  watch path disagreed about what "inside the package" meant.

  **This closes a gap in the method, not a live escape.** `File::allFiles()` leaves Symfony
  Finder's `followLinks` off, so a symlinked directory is never descended into and the scan
  cannot presently hand `extractIconData()` a file from outside the tree. The guard earns its
  place because the method is reachable independently of `scanDiskIcons()`, and because the
  rule now sits where the read happens rather than resting on a caller that is safe by
  default. A test pins Finder's behaviour, so enabling `followLinks` later changes that
  pairing deliberately instead of silently.

  **Mutation-checked:** removing the containment block fails exactly the two new rejection
  tests -- a file reached through a symlinked directory, and a `..` traversal -- and leaves
  the other four green.

### [0.3.0] - 2026-09-21

#### Removed

- **`ichava::ichava-core.make:icon-package`, the scaffolder, and the `stubs/` tree.**
  They now live in [`ichava/icon-package-scaffolder`](https://github.com/ichava/icon-package-scaffolder),
  a dev-only package. The replacement command is:

  ```bash
  composer require --dev ichava/icon-package-scaffolder
  php artisan ichava::icon-package-scaffolder.make
  ```

  **This is the whole reason for the major-series bump.** Removing a registered command is
  breaking for anything that invoked it, and a `0.x` caret pins the minor, so `^0.2` will not
  resolve to `0.3.0`: consumers move deliberately rather than by accident. Nothing else about
  core changed -- the engine, the registry, the Blade base and every other command are as they
  were in `0.2.7`.

  What core keeps is what packs actually consume. `Support\ServiceProvider`, `IconRegistry`,
  the seeder and the SVG pipeline are untouched, so an installed pack is unaffected by this
  release; only the act of *creating* a new pack moved.

  The extraction was gated on generating byte-identical output. Scaffolding from the new
  package produces the same 24 files (single-set) and 25 files (multi-variant) as this
  command did, compared with `diff -r`, so a pack scaffolded after the move is indistinguishable
  from one scaffolded before it.

- **`tests/Feature/MakeIconPackageCommandTest.php` and `tests/Feature/StubEstateParityTest.php`.**
  The parity guard moved to the new package with the stub tree it guards. It belongs beside the
  stubs: core no longer has a stub tree to be wrong about, and a guard that outlives the thing
  it guards is the failure mode that guard exists to prevent.

- **The `flag-icons` sibling clone from `tests.yml`.** It existed only so the parity guard could
  read a real pack's manifest off disk. That guard is gone from this repo, so the clone is too;
  it moved to the new package's `tests.yml` unchanged.

#### Added

- **A `suggest` entry naming the replacement package and command**, so `composer suggest`
  answers "where did `make:icon-package` go" without a changelog archaeology trip.

- **`ichava/icon-package-scaffolder: ^0.1.0` as a `require-dev`**, with the VCS `repositories`
  entry it needs. Nothing in this ecosystem is on Packagist, so the constraint alone would be
  inert -- Composer would consult Packagist, get a 404, and fail to resolve.

  This landed after the package was published and tagged, not with the removal. A `require-dev`
  on a package that does not exist yet is not a dependency, it is a red build, and it would have
  blocked a deletion that was independently verified. Verified by resolving it for real against
  the VCS repositories before adding the line, rather than by assuming a tag is enough.

#### Changed

- **`CommandNamingTest`'s dataset lost the scaffolder row**, since the command is gone. The
  `make:` squatting guard is kept rather than deleted with it: it asserts about the live
  registry rather than about a class this package still ships, so it now also catches a consumer
  installing a scaffolder that registers the bare name -- the case core can no longer see for
  itself.

### [0.2.8] - 2026-09-21

#### Fixed

- **Search terms match literally.** `%` and `_` in a query acted as `LIKE` wildcards, widening
  results and forcing full-table scans. Both search scopes now escape them — along with the
  escape character itself — using an explicit `ESCAPE '!'` clause.

  Two drivers dictate that shape. SQLite has no default escape character, so without the
  clause the escape byte would match literally and the fix would silently not apply there.
  And the escape character cannot be a backslash: inside a MySQL string literal a backslash is
  itself an escape, so `ESCAPE '\'` is unterminated and every search fails with a 1064 syntax
  error. Caught by the MySQL and MariaDB lanes while SQLite and PostgreSQL stayed green.

- **The icon watcher rejects symlinks and oversized files.** Extraction read whatever the scan
  found, with no size cap and following symlinks — so a symlink inside a watched directory
  pointed the reader anywhere on disk, and an arbitrarily large file was read whole into memory.
  Both are now refused, using the same `max_file_size` cap as the SVG driver.

  The refusal is per file, not per scan: `extractIconData()` throws, and the loop in
  `scanPackageIcons()` catches, logs a warning and carries on. One bad file is skipped rather
  than taking the whole directory's scan down with it.

### [0.2.7] - 2026-09-21

#### Added

- **A carrier-grade NAT guard test at the level the guard actually runs.**
  `IconPackUpdateCheckerTest` now covers a pack whose `version_check_url` host resolves into
  `100.64.0.0/10`: the check reports `error` and `Http::assertNothingSent()` holds, so the
  refusal is pinned at the point a request would otherwise be made.

  `PublicIpBoundaryTest` pins the predicate, and `blocks a host that resolves to a private
  address` already pins that `checkOne()` consults it: dropping the `isPublicIp()` call from
  `isAllowedVersionCheckUrl()` fails five tests, that one included. What no test covered is
  `100.64.0.0/10` specifically at the boundary. It is the entry in `BLOCKED_V4` most likely to
  be removed by someone reading RFC 6598 space as public, and nothing outside the predicate
  tests would have noticed.

  The fixture gained `cgnat.test` rather than a literal address, because a literal one
  short-circuits `resolveHostIps()` before the resolver runs and would exercise a different path.

  **Mutation-checked:** removing `'100.64.0.0/10'` from `BLOCKED_V4` fails this test.

#### Fixed

- **The catalog sync workflow could only succeed on the first run after a merge.** It pushes to
  a single stable branch, `chore/sync-icon-sets`, so each run updates one pull request instead of
  opening a new one. `actions/checkout` fetches only the default branch, so there was no
  `refs/remotes/origin/chore/sync-icon-sets` for `--force-with-lease` to compare against, and git
  rejected the push with `! [rejected] ... (stale info)`.

  The pattern is the giveaway: it failed on 17, 18, 20 and 21 September and passed on the 19th.
  Creating a ref needs no lease, so the first run after the branch was merged away succeeded, and
  every run while the branch existed failed. "Stale info" reads like a race, and this was not one.

  The branch is now fetched into its remote-tracking ref before branching off `main`. The lease
  is kept rather than swapped for a plain `--force`: it still refuses to clobber a push that
  arrived after that fetch, which is the case it exists for.

- **The same workflow had stopped opening pull requests, silently.** Its guard was
  `gh pr view "$BRANCH"`, which resolves a branch to its most recent pull request **whatever its
  state**. Once the first one was merged, every later run matched that merged PR, printed
  "Pull request already open", skipped creation and exited 0.

  Worse than the push failure it sat next to: that one at least went red. This reported success
  while the catalog change stayed on the branch with nothing tracking it. It is now
  `gh pr list --head "$BRANCH" --state open`, which is the question being asked.

- **`make:icon-package` scaffolded a forbidden `docs/README.md` index.** The standard is one
  README per repo: the index is the package README's own docs section, and a standalone
  `docs/README.md` duplicates it and then drifts out of step with it. None of the five packs in
  the estate has one, so every scaffolded pack diverged from the estate on its first commit.

  The stub is deleted and both of its lists are relocated into `README.md.stub` under a
  `## Pack-specific docs` section, matching the shape `flag-icons` already uses — the three
  pack pages, and the cross-references into the shared documentation repo. Nothing is lost;
  deleting the index without moving its links would have left `docs/variants.md`,
  `docs/customization.md` and `docs/attribution.md` scaffolded but unreachable.

  It dates to `Initial release`, the same commit as the `ichava/core: ^1.0` constraint fixed in
  0.2.6 — the ninth member of that drift set rather than a regression from it.

  **Mutation-checked, both directions:** restoring the index fails the new parity case, and
  stripping the README links fails it too. The second is the one that matters, because the
  obvious fix is a bare deletion that silently orphans three pages.

### [0.2.6] - 2026-09-21

#### Fixed

- **`make:icon-package` generated a package that could not be installed.** Eight values in
  `stubs/icon-package/` had drifted from the five real packs, and nothing compared the two, so
  every scaffold since the drift began was born broken. The decisive one: the stub required
  `ichava/core: ^1.0`, a version that has never existed, and shipped no `repositories` block --
  so Composer consulted only Packagist, which answers 404 for every `ichava/*`. Resolution was
  impossible, not merely wrong.

  | Was | Now |
  |---|---|
  | `ichava/core: ^1.0` | `^0.2.5`, plus the four VCS `repositories` a pack needs |
  | `php: ^8.3` | `^8.4.1 \|\| ^8.5` |
  | `illuminate/support: ^10.0\|^12.0\|^13.0` | `^13.0` |
  | `laranail/package-tools` absent | required, since the generated provider imports it |
  | `Simtabi\Laranail\PackageTools\*` | `Simtabi\Laranail\Package\Tools\*` |
  | `ichava:update-<pack>-icons` | `ichava::<pack>-icons.update` |
  | `orchestra/testbench: ^8.0\|^10.0\|^11.0` | `^11.0` |
  | `pestphp/pest: ^2.0\|^3.0` | `^4.6 \|\| ^5.0` |

  The namespace and command-name entries are the instructive ones: both were fixed in the five
  real packs and never propagated here, so the scaffolder kept emitting conventions the estate
  had already retired. The bare `ichava:update-…` name in particular is exactly the flat-map
  collision the namespaced scheme exists to prevent.

#### Added

- **Scaffolded packages now ship the four workflows every real pack has** -- `tests`,
  `code-quality`, `release` and `sync-upstream`. A pack generated before this had no CI at all,
  so its tests never ran anywhere.

- **`StubEstateParityTest` compares the stub against a real pack, not against literals.** It
  reads `flag-icons/composer.json` and its provider off disk and asserts the scaffolded output
  agrees. Hardcoded expectations are how all eight defects survived: a literal encodes the
  estate as it was the day it was written, then ages silently beside the thing it guards. The
  test skips when the sibling is absent, since CI clones one repo and a false red there would
  train people to ignore it.

### [0.2.5] - 2026-09-21

#### Security

- **The version-check address guard judged addresses by notation, and missed most of the
  special-purpose registry.** `isPublicIp()` used PHP's
  `FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE` plus a `127.` prefix check. That pair
  covers RFC 1918, loopback and link-local — **169.254.169.254 cloud metadata was correctly
  blocked** — and admits everything else IANA marks special-purpose.

  Measured against the predicate rather than read off the flags, it accepted:
  `100.64.0.0/10` carrier-grade NAT, `192.0.0.0/24`, `198.18.0.0/15` benchmarking, all three
  TEST-NET documentation blocks, and `224.0.0.0/4` multicast.

  **Some of the gaps reached loopback.** Four IPv6 forms carry an IPv4 address inside them, and
  the old check judged the notation rather than the address: `64:ff9b::7f00:1` (NAT64),
  `2002:7f00:1::` (6to4) and `::7f00:1` (IPv4-compatible, RFC 4291 2.5.5.1) all mean
  **127.0.0.1** and all passed. `::ffff:127.0.0.1` happened to be caught; that it was, while
  its three siblings were not, is the sign the check was reading spelling rather than value.

  The IPv4-compatible form is the weakest of the four — deprecated since 2006, and most stacks
  will not route it — but `::a9fe:a9fe` is cloud metadata written in it, and a notation that
  carries a blocked value and is accepted anyway is the exact defect this change exists to
  remove.

  The predicate is now an explicit IANA special-purpose block list for v4 and v6, and the three
  IPv4-carrying IPv6 forms are unwrapped and judged as the address they carry, so the answer
  cannot depend on how an address is written.

  Exploiting it needed a malicious or compromised pack's `version_check_url`, and the
  loopback-reaching cases additionally needed NAT64 or 6to4 on the host — narrow, but the
  guard exists precisely because a pack's config is not trusted input.

  `tests/Unit/PublicIpBoundaryTest.php` pins 32 blocked addresses and 5 routable ones, and
  asserts that all **five** spellings of loopback answer identically. **Mutation-checked:**
  restoring the previous implementation fails 14 of them.

  > The count in that last assertion is load-bearing. The first version of this fix unwrapped
  > three notations and left `::7f00:1` accepted — which made "by value, not notation" false as
  > stated, while reading as though it were true. A claim about notation is only worth as much
  > as the enumeration behind it.

  > `fake_host_resolver()` in `IconPackUpdateCheckerTest` had to move off `192.0.2.0/24`. It
  > chose TEST-NET-1 deliberately, because the guard treated documentation space as routable
  > while it could never be a real destination — a neat trick that depended on this gap. With
  > the registry blocked, no address is both allowed and guaranteed-unroutable, so the fixture
  > now uses real public addresses and takes its inertness from the stub resolver and
  > `Http::fake()` instead of from the range.

#### Added

- **`IconPackUpdateChecker` takes an optional host resolver** (constructor argument or
  `setHostResolver()`), so a test can say what a name resolves to without a working
  DNS server. Production leaves it unset and the system resolver is used exactly as
  before.

  The seam substitutes *what a name resolves to*, never *whether an address is
  allowed*. A literal address short-circuits before the resolver is consulted, and
  every address the resolver returns is still validated and still has to clear the
  public-IP check — so it cannot be used to reach a private host. Three tests pin
  that: a name resolving into a private range, a name resolving to nothing, and a
  literal `127.0.0.1` handed a resolver that answers everything with a public
  address. Each fails if the guard, the short-circuit, or the public-IP check is
  removed.

#### Fixed

- **Eight unit tests no longer depend on live DNS.** The SSRF guard added in 0.2.4
  resolves `version_check_url` before any request is made, and `Http::fake()` does not
  intercept name resolution — so the guard failed closed and the tests failed with
  `null` versions for any contributor offline, in a sandbox, or behind a restrictive
  resolver. CI resolves fine, so nothing flagged it. The tests now inject a resolver
  and touch the network nowhere.

- **The cloud-metadata test now exercises the check it is named for.** Its fixture URL
  was `http://169.254.169.254/…`, so the scheme check rejected it and the address check
  never ran. It is `https://` now; the plain-`http` case is still covered by the
  non-https test.

### [0.2.4] - 2026-09-21

#### Added

- **`release.yml`** — tag-driven, so a `v*.*.*` push publishes a release whose body is that
  version's CHANGELOG section rather than auto-generated notes, plus a CycloneDX SBOM of the
  runtime dependency tree.

  It **fails closed when the tagged version has no CHANGELOG section**. Both releases before
  this workflow existed were cut by hand against the API, and the second went wrong exactly
  there: a transport error killed the merge call, the script carried on, and a `v0.2.1` tag was
  published pointing at `v0.2.0`'s commit — a tag whose version had no section at all. That
  tag was deleted within the minute, but nothing except a person noticing stood in the way.

#### Fixed

- **Sync icon sets catalog no longer pushes to `main`.** Branch protection rejects direct
  pushes (GH013), so the workflow now commits to the stable branch `chore/sync-icon-sets`
  and opens (or updates) a single pull request instead of one per run.

- **Catalog tests no longer assert hardcoded snapshot values.** The daily sync refreshes
  `icon-sets.json` (counts, versions), so exact assertions broke on every sync. The suite
  now checks the stable pins (`key`/`package`/`repository`) and only the shape of the
  synced fields, deriving expected versions from the loaded catalog.

- **Workflow tokens scoped to least privilege.** `tests.yml` and `code-quality.yml`
  ran with the repository default token; both now declare `permissions:
  contents: read`.

#### Security

- **Post-sanitizer attributes now pass the sanitizer gate.** `process()` sanitized the
  file and then applied every caller-supplied attribute unchecked, so `onload`,
  `href="javascript:…"`, malicious `style` values and quote-breaking keys (via the
  defer `buildHtml()` path) survived into rendered output. Both sinks now enforce the
  same allow-list and value checks as file-content sanitization; legitimate `class`,
  `id`, sizing, `role`, `aria-*`, `data-*`, `title` and safe `style` values pass
  through unchanged.

- **Icon file reads are contained to the package directory.** A poisoned `path` row
  (`../…`, a symlink, or an absolute stored path) made `svg_content` and `file_size`
  read outside the package base directory. Both readers now resolve through
  `realpath()` and return `null` on escape, behaving exactly like a missing file;
  rows without a registered base keep the legacy absolute-path behaviour.

- **Off-document paint URLs are rejected everywhere.** The post-sanitizer gate checked
  `url()` targets on `style` only, so `fill`, `stroke`, `clip-path`, `mask` and
  `filter` values like `url(https://…)` survived into rendered output and would make
  viewers fetch an attacker URL. The fragment-only rule now applies to every
  attribute value, in file content as well as applied attributes; plain paint values
  and `url(#fragment)` references are unaffected.

- **Sanitizer policy flags are enforced, not just declared.** `stripComments`,
  `stripDoctype` and `stripEntities` existed in `svg-policy.json` with no PHP
  reader, so comments survived the main read path and entity references lingered.
  The sanitizer now honors all three, and the blocked-protocol list gains `blob:`,
  `filesystem:`, `jar:` and `data:text/plain`.

- **SVG driver loads are contained to the package directory.** `load()` only checked
  the path against its own directory, so any absolute path passed. Callers can now
  pin loads to a base directory — the registry passes each set's own — and escapes
  are rejected instead of read.

- **Debug render errors no longer leak paths.** The `app.debug` fallback embedded
  the exception message — including absolute filesystem paths — in an HTML comment.
  It now carries only the exception class.

- **Pack update checks no longer request arbitrary URLs.** The `version_check_url`
  from a pack's config was fetched with no validation, so a malicious pack could
  aim it at the local network. Only `https` URLs with publicly routable hosts are
  requested now, redirects are not followed, and anything else reports an error
  without sending.

### [0.2.3] - 2026-09-16

#### Fixed

- **Readiness was decided against a schema that has never existed**, so `info status` reported
  `UNINITIALIZED` on a fully migrated and seeded database, and both auto-seed listeners — which
  gate on the same check — never fired.

  `IchavaLifecycleManager::hasMigrations()` required `category` and `svg_content` on
  `ichava_icons`. A category is a row in `ichava_icon_terms` reached through the polymorphic
  pivot, and `svg_content` is an accessor that reads the file from disk; the migration says so
  directly — *"File Information (NOT the content!)"*. The check therefore returned `false` on
  every install ever made, and `hasSeeds()` short-circuits on it, so that reported `false` too.

  Verified against a real application holding 138,480 icons: `Migrations ✅ / Seeds ✅ / READY`,
  where it previously said `NOT READY / UNINITIALIZED`. `tests/Feature/LifecycleReadinessTest.php`
  pins the check against the migration, so a column the schema lacks cannot be required again.

### [0.2.2] - 2026-09-16

#### Fixed

- **`ichava::ichava-core.database migrate` never ran a migration.** `runMigrations()` passed
  `migrate` a literal `--path platform/ichava/ichava/database/migrations` — a layout from
  another project. `migrate --path` against a directory that does not exist runs nothing and
  **exits 0**, so the command printed its success outro, returned `0`, and created no tables.
  In every consuming application, for the whole life of the package.

  The path is resolved from the service's own file now, passed with `--realpath`, and a missing
  directory returns a failure code instead of a silent success.

  Nothing caught it because the suite runs migrations through Testbench, which loads the
  registered path directly and never calls this service. It surfaced by running the command in
  a real application and then reading `sqlite_master` rather than the exit code.
  `tests/Unit/MigrationPathTest.php` now refuses any relative `--path` literal in `src/`.

### [0.2.1] - 2026-09-16

#### Fixed

- **Six call sites still invoked commands by the names `0.2.0` retired**, so the paths through
  them raised `CommandNotFoundException` at runtime: the `cleanup-logs` and `watch` scheduled
  tasks, both `ichava::ichava-core.database` calls inside the installer, the cache rebuild in
  `IconCacheService::rebuild()`, and the `argv` sniff in `AutoSeedIconsOnRegistration` that
  skips auto-seeding during an explicit database command — that one failed silently by simply
  never matching again.

  They are string literals that nothing type-checks, on paths this suite does not exercise;
  the first report came from `ichava/browser` running against the released `0.2.0` tag.
  `tests/Unit/CommandInvocationTest.php` now reads the source for invocation sites, because
  the defect is inert until the line runs and there is nothing to inspect at runtime before
  that.

### [0.2.0] - 2026-09-16

#### Breaking

- **Artisan commands are now namespaced `ichava::ichava-core.<command>`, and the bare names are
  gone.** Includes `ichava:install`, added in #21 while this was in flight. The old names are
  **not** retained as aliases: an alias like `ichava:cache` is still a generic key in Artisan's
  flat command map, which is exactly the collision the namespaced name exists to prevent, and
  keeping it would make the convention decorative. `make:icon-package` additionally registered
  into Laravel's own `make:` namespace.
- **`ajaxray/ansikit` dropped from `require`.** Terminal output in `IchavaSeeder` now goes
  through the command it already held, so it honours `--quiet`, `--no-ansi` and redirection,
  which raw ANSI writes to STDOUT did not.

- **Config renamed: `config/core.php` → `config/ichava-core.php`, key `ichava.core.*` → `ichava.ichava-core.*`.** Republish with `php artisan vendor:publish --tag=ichava::ichava-core-config` and update every `config('ichava.core.*')` read, including host apps and sibling `ichava/*` packages. Published overrides at the old nested path are no longer loaded.

#### Added

- **Tested support for SQLite, PostgreSQL, MySQL and MariaDB.** CI runs the suite against
  PostgreSQL 17, MySQL 8.4 and MariaDB 11.4 as service containers alongside the existing
  SQLite lane, and `tests/TestCase.php` reads `DB_CONNECTION` so the same suite targets any
  of the four locally. See `documentation/core/databases.md`.
- PHPStan static analysis (level 0) with `composer analyse` wired into CI.

#### Fixed

- Nine commands registered bare generic slugs into Artisan's flat command map, where a second
  package claiming the same key replaces the first silently rather than colliding. All now
  carry vendor and slug, pinned by a test that reads the live console registry rather than
  `$signature` — the `::` name only survives because a trait writes it past Symfony's
  `validateName()`, so reading the property would pass against a registration that never took.
- The `make:icon-package` scaffolder stub emitted `#[AsCommand(name: 'ichava:update-…-icons')]`,
  so every pack generated from it reintroduced a bare name. It now emits
  `{{vendorKebab}}::{{kebabName}}-icons.update`.

- **Icon search was broken on PostgreSQL.** `FtsLanguageHelper` and `Icon::scopeFuzzySearch()`
  called `jsonb_array_elements_text()` against `tags`, `keywords` and `search_text`, which are
  `json` columns — `$table->json()` emits `json`, not `jsonb`, on PostgreSQL, and no implicit
  cast exists between the two, so the call resolved to no function at all. The migration's own
  trigger had always done this correctly. Five call sites now cast explicitly. Nothing caught it
  because the suite ran only on SQLite, which never reaches that code.
- `IconSetBuilder::all()` and `get('all')` addressed the same cache key, so one overwrote the
  other and a reader expecting a single icon payload was handed a map of them. Set keys and icon
  keys are now namespaced apart.
- `Icon::getPackageCounts()` passed a TTL as a third positional argument to a two-parameter
  `remember()`. PHP discards surplus arguments to a userland function without complaint, so the
  24-hour lifetime it asked for was never applied. `remember()` takes a `$ttl` parameter now and
  the call site passes it by name.
- SQLite test runs never enforced foreign keys, so the schema's cascading deletes went
  unexercised on the only driver that ran. `foreign_key_constraints` is on in the test harness.
- `tests/TestCase.php` set `ichava.cache_enabled`, `ichava.cache_driver` and `ichava.default_set`
  — bare keys that no code reads. Replaced with the live `ichava.ichava-core.default_set`.

- `IconSetBuilder::get()`/`all()` cached raw `IconData` objects, which Laravel 13 returns as `__PHP_Incomplete_Class` (`cache.serializable_classes` defaults to `false`). Every page refresh after the first failed with a `TypeError`. Payloads are now cached as plain arrays and rehydrated via `IconData::toArray()`/`fromArray()`; stale object entries are forgotten, rediscovered, and orphaned by a cache version bump (`v1` → `v2`).
- `<x-ichava::icon class="...">` silently dropped every Blade attribute. The compiled template calls `render()` before `withAttributes()` populates the bag, so the eagerly built SVG froze before `class` arrived (the fluent `ichava()->class()` path was unaffected). `IconComponent::render()` now returns a deferred `Htmlable` built in `toHtml()`, after the bag is set; direct callers can use the new `renderNow()` for an immediate string (note the `render()` signature change).
- Icon examples now use variant-prefixed Tabler paths (`outline/home`, `filled/home`). Bare `ichava/tabler-icons::home` does not resolve.
- `IconDiscoveryService` missing `IchavaException` import left 7 catch blocks dead.
- `SvgDriver` threw non-existent `IconRenderException`; now uses `IchavaException::renderFailed()` with chained previous exception.
- `PerformanceTimer` type-hint pointed at wrong `IchavaLogger` namespace.
- Facade imports (`DB`, `Schema`) made explicit in `IconPreferenceService`.
- `FtsLanguageHelper::getLanguages()` called an instance method statically.

#### Changed

- Hardened CI workflows: concurrency groups, job timeouts, problem matchers, docs-only skip paths, and tidy composer scripts.
- CI branch triggers standardized on `main` only.

### [0.1.1] - 2026-09-02

Patch rather than a minor so that consumers on `^0.1` pick it up without a constraint change.
The additions are new public surface; nothing existing changed shape.

#### Added

- `SvgProcessingService::renderFingerprint()` -- a short digest of everything that decides the
  output bytes for a given input file: the three allow-lists, the optimization level and a
  `RENDER_PIPELINE_VERSION` constant for code changes config cannot see.
- `Icon::render_version` -- `file_hash` combined with that fingerprint, identifying the exact
  bytes an icon renders to.

- `Support\SvgPolicy`, the reader for `resources/security/svg-policy.json` -- the single
  definition of what survives SVG sanitisation, shipped with the package and read by every
  runtime rather than duplicated into each one.
- 26 elements and 23 attributes the shipped policy stripped: `filter` and every `fe*`
  primitive, `pattern`, `textPath`, `switch`, `metadata`; `stroke-dasharray`,
  `stroke-dashoffset`, `stroke-miterlimit`, `transform-origin`, `patternUnits`,
  `patternTransform`, the `font-*` and text-layout attributes, `vector-effect`,
  `paint-order`, `shape-rendering`.

- An archetype rendering gate (`SvgArchetypeRegressionTest`) over real corpus icons, one per
  archetype rather than one per pack, with provenance in
  `tests/fixtures/archetypes/manifest.json`. Three rendering defects accumulated in this
  subsystem without detection because nothing rendered an icon in CI.

#### Changed

- `SanitizesSvg` reads the reference attributes and the fragment pattern from the policy
  instead of its own constants. They were constants, so emptying `fragmentOnlyRefs` in the
  policy changed every client and nothing here. Not a hole, since the value check still ran,
  but it made a section of the policy decorative on the server.
- `ichava.core.svg.*` now derives from `resources/security/svg-policy.json` instead of
  being a second list of literals in `config/core.php`. A host can still publish the config
  and narrow it; what is no longer possible is the two drifting apart by accident. Note
  `config:cache` freezes the resolved arrays, so a policy edit needs `config:clear`.
- The SVG cache key is now `svg:{id}:{render_version}` rather than `svg:{id}:{file_hash}`.
  The cached value is the *processed* SVG -- ids namespaced, sizing normalised, allow-list
  applied -- so a file hash never identified it: widening the policy changes every icon while
  every file hash stays put. Existing cache entries are orphaned and repopulate on first read.

#### Why

`ichava/browser` serves the SVG endpoint with `Cache-Control: immutable, max-age=31536000`,
which is a promise that a URL's bytes never change. It could not keep that promise on a URL
keyed by icon id. `render_version` is the token that makes the URL content-addressed, and it
has to cover the render policy as well as the file, or the next allow-list widening would ship
into a year of cached responses produced by the previous policy.

### [0.1.0] - 2026-08-31

First open-source release. The engine of the Ichava icon ecosystem: registry, models, seeder,
cache, SVG pipeline, Blade components, Artisan commands and the package scaffolder. Ships **zero
HTTP surface**, so `composer require ichava/core` alone gives a working headless icon engine; the
REST API and the browser SPA live in `ichava/browser`.

Earlier `v1.x` and `v2.x` tags existed on GitHub and were never published to Packagist. They are
withdrawn: the ecosystem restarts from a single `0.1.0` across every package. Nothing depended on
them.

#### Added

- `IconRegistry` with runtime pack discovery, `register()`/`unregister()`, and registration
  events that drive automatic seeding and cache invalidation.
- Database layer: `Icon` and `IconTerm` models, migrations, and a chunked seeder that dispatches
  1,000-row jobs onto the `ichava-icons` queue with multi-level de-duplication and a cache lock
  against concurrent seeds.
- `<x-ichava::icon>` Blade component, the `@ichava_defs` and `@ichava_csp_nonce` directives, and a
  global helper.
- Artisan commands: `ichava:database`, `ichava:cache`, `ichava:info`, `ichava:job-status`,
  `ichava:check-icon-updates`, `ichava:watch-icon-files`, `ichava:cleanup-logs` and
  `make:icon-package`.
- `make:icon-package` scaffolder that walks `stubs/icon-package/` and substitutes mustache tokens
  in both file contents and path segments, so adding a file to the scaffold is a drop-in.
- Dedicated log channels (`ichava`, `ichava-icons`, `ichava-audit`), `AuditLogger` with a
  `SecurityAuditEvent` per record, and `SecurityNonce` for CSP.
- Path handling that accepts both `vendor/package::category/icon` and the dot form, normalised
  through a single `PathResolver`.

#### Security

- **SVG served through the model is sanitised.** The `svg_content` accessor was a bare
  `File::get()`, so whatever a pack shipped reached consumers verbatim: including the
  `foreignObject`, `script` and `image` elements present in the shipped packs. The JSON path
  mattered most: `IconBrowserService` places the string into an API payload where no response
  header helps and the client injects it into the DOM. Sanitisation now happens at the accessor,
  the single point every consumer reads through, and the result is cached post-sanitisation. A
  file the sanitiser rejects yields an empty string rather than falling back to raw markup.
- **The sanitiser blocks by value rather than by name.** `href` and `xlink:href` survive as
  same-document fragments only; a `style` value keeps its declarations but any `url()` must target
  a fragment, and `behavior:`/`-moz-binding` are refused. Dangerous protocols are matched anywhere
  in a value, with whitespace and control characters collapsed first, rather than only at its
  start.
- `role` and `aria-*` survive, so an icon shipping `<title>`/`<desc>` keeps a reachable accessible
  name.

#### Fixed

- **The package config now loads at the key the source reads.** The file was `config/ichava.php`
  while the package short name is `core`, so it merged at `ichava.core.ichava.*` while every read
  site used `config('ichava.*')`. All 68 returned `null` and fell through to hardcoded defaults,
  which left the entire shipped configuration inert: cache TTLs, `database.batch_size`, queue,
  logging, optimization, `custom-icons.sets`, `prefix`, the whole `security` block and every
  `ICHAVA_*` environment variable. The file is now `config/core.php` and the key is `ichava.core`.
- **Allow-lists are matched case-insensitively.** They are authored in SVG's own casing, and node
  names were compared lowercased, so `clipPath`, `linearGradient` and `radialGradient` could never
  match and were removed from every icon despite being allowed. Gradient icons lost their paint
  source and kept a dangling `fill="url(#g)"`.
- **Search no longer discards active filters.** Package, category and variant filters sat in an
  `else` branch behind `if (search)`, so selecting a package and then typing a query returned
  matches from every package.
- **Search runs on non-PostgreSQL drivers.** `scopeFuzzySearch`, documented as the fallback for
  exactly those drivers, used `jsonb_array_elements_text()`, which only PostgreSQL provides. Any
  search on SQLite or MySQL failed outright.
- `IconCacheService` referenced an undefined `$this->config` property in three methods.

#### Requirements

- PHP `^8.4.1 || ^8.5`, `illuminate/support` `^13.0`.
- `laranail/package-tools`, `laranail/console` and `laranail/enumerator`, all `^0.1.0`. None is
  published on Packagist, so the package declares VCS repository entries for all three.
