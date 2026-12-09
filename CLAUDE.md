# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Working style

**Do not ask for permission to run commands. Just run them.** This covers tests, artisan, composer, npm, git (branching, committing, merging), migrations on the dev database and anything else needed to finish the task. Report what you did afterwards.

The one exception follows from what the command does, not from asking: `git deploy` / `git push production main` updates the live site, so do it only when the task is to deploy.

## Environments

This checkout (`/var/www/html/cms-dev`) is **dev**, served at https://dev.convergecms.com with database `convergecms_dev`. Production is a separate checkout at `/var/www/html/cms`. **Never edit files in `/var/www/html/cms`**: git refuses pushes to production when its working tree is dirty. See [DEPLOYMENT.md](DEPLOYMENT.md) for the full setup.

- Deploy: `git deploy` (a git alias for `git push origin main && git push production main`). The production post-receive hook runs [bin/deploy](bin/deploy): composer without dev packages, `migrate --force`, `npm ci && npm run build`, caches, `queue:restart`, then `chown www-data`.
- Dev uses queue `sync` and mail `log`. Production uses Redis with the supervisor worker `cms-worker`. Both share one Redis server, separated by prefixes.
- Production has no dev packages, so run tests in dev only.

## Commands

```bash
php artisan test                                  # full suite
php artisan test --filter=MediaLibraryTest        # one class
php artisan test --filter=test_method_name        # one test
php artisan test tests/Feature/ContactFormTest.php
vendor/bin/pint                                   # format PHP (Laravel Pint)
npm run build                                     # Vite + Tailwind v4 assets
php artisan cms:import-portland [--draft]         # re-runnable import of the captured Portland site
```

Tests use **MySQL database `convergecms_test`** (set in [phpunit.xml](phpunit.xml)), not SQLite.

**File ownership:** the shell runs as root, but the site runs as `www-data`. Tests and artisan write compiled views into `storage/framework/views`; when those files are owned by root, the site fails with `touch(): Utime failed: Operation not permitted`. After running tests, artisan or `npm run build`, run `chown -R www-data:www-data storage bootstrap/cache public/build`, or run artisan as `sudo -u www-data php artisan …`.

## Stack

Laravel 13, PHP 8.3, Filament 5 (admin panel at `/admin`, [AdminPanelProvider](app/Providers/Filament/AdminPanelProvider.php)), Livewire, Tailwind 4, PHPUnit 12. Spatie packages: medialibrary, activitylog, sluggable, sitemap.

## Architecture

**Public site rendering.** [routes/web.php](routes/web.php) ends with a catch-all `/{slug}` route, so new public routes must be added above it. [PageController](app/Http/Controllers/PageController.php) loads a published `Page` and renders the view given by `$page->template->view()` ([PageTemplate](app/Enums/PageTemplate.php) enum → `resources/views/templates/*`). [GlobalComposer](app/View/Composers/GlobalComposer.php) injects the `primary` and `footer` menus into every view. The [HandleRedirects](app/Http/Middleware/HandleRedirects.php) middleware, appended to the web group, serves redirects managed in the admin.

**Page builder (Sections template).** Section blocks are defined in [PageSections.php](app/Filament/Resources/Pages/Schemas/PageSections.php) (a Filament `Builder`) and stored as JSON in `pages.sections`. Each block type `foo` is rendered by `resources/views/sections/foo.blade.php`, which receives `$data`. Styles live in `resources/css/sections.css`. To add a section type, add the block, the Blade view and the CSS, plus a picker description (`PageSections::DESCRIPTIONS`) and a line-drawing thumbnail (`resources/views/filament/block-picker/thumbs/{type}.blade.php`). The "Add section" picker shows those as cards because `blockLabel()` returns HTML only when Filament asks without state, which only the picker does. Rich-text fields are stored as TipTap JSON and rendered with [TiptapRenderer](app/Support/TiptapRenderer.php).

**Theme and Design panel.** The site's colours and fonts are design tokens in the active [Theme](app/Models/Theme.php) (`themes` table, edited by Site Admins at System → Theme, [ThemeSettings](app/Filament/Pages/ThemeSettings.php); defaults and the font list in [config/theme.php](config/theme.php)). The layout outputs them as CSS variables (`--cms-{core key}`, `--cms-color-{key}`, `--cms-serif`, `--cms-sans`) with `html:root`, overriding the defaults in `site.css`. Use those variables in CSS, never hard-coded colours. Every section block includes the collapsible [DesignPanel](app/Filament/Forms/DesignPanel.php) (stored under `data.design`; note `data.style` is the call-to-action's dark/light choice). Each section view opens with `<section{!! SectionDesign::attributes($data, [classes]) !!}>` and marks its content wrapper with `cms-box`; [SectionDesign](app/Support/SectionDesign.php) only outputs whitelisted values or theme keys, so stored data can't inject CSS. Spacing sizes are the `--cms-space-*` scale in `site.css`.

**Components and Card grid.** Site Admins build reusable components (cards) at Content → Components ([DesignComponentResource](app/Filament/Resources/DesignComponents/DesignComponentResource.php), model [DesignComponent](app/Models/DesignComponent.php), named so to avoid clashing with Laravel/Filament `Component`). A component is a container style plus an ordered Filament Builder of elements ([ComponentElements](app/Filament/Forms/ComponentElements.php): image, heading, text, button, icon, divider, spacer, one level of row). Each element has a stable `key`; elements with `slot` on are filled in per card. The `card_grid` section stores only `component_id` and each card's `slots.{key}.*`, with fields built by [CardSlots](app/Filament/Forms/CardSlots.php), so editing a component changes every page using it. Rendering is `resources/views/cms-components/` (shared by the site and the admin's live-preview iframe) with whitelisted styles from [ComponentDesign](app/Support/ComponentDesign.php), including `safeUrl()` for links; CSS in `resources/css/components.css`. Components in use can't be deleted (`DesignComponent::usage()`), and `MediaAsset::usage()` also scans component designs.

**Media Library.** Section images store a [MediaAsset](app/Models/MediaAsset.php) id, never a path, under the keys in `MediaAsset::SECTION_KEYS` (`background_image_id`, `image_id`). A new image field must use one of those keys, or a new key added to that list, so that the usage tracking that blocks deletion still works (`MediaAsset::usage()` and `MediaInUseException`). The picker is [MediaPicker](app/Filament/Forms/MediaPicker.php). Only raster formats are accepted; SVG is excluded on purpose because of stored XSS.

**Draft with AI.** The Pages list has a "Draft with AI" action ([DraftWithAiAction](app/Filament/Resources/Pages/Actions/DraftWithAiAction.php)): the editor describes a page, [PageDrafter](app/Support/Ai/PageDrafter.php) asks Claude for sections (structured outputs, via [ClaudeClient](app/Support/Ai/ClaudeClient.php) and the `anthropic-ai/sdk` package) and saves a new draft. The reply schema is one flat section shape for all types, because a union per type is too large for structured outputs; PageDrafter maps it to each type and treats it as untrusted (whitelisted fields, sanitized rich text, `safeUrl()`, existing Media Library ids and theme colours only). A new section type must be added to its prompt, schema and mapping to be draftable (`card_grid` isn't yet). Key `ANTHROPIC_API_KEY`, rate limit `AI_DRAFTS_PER_HOUR` ([config/services.php](config/services.php)); the action is hidden without a key. phpunit.xml blanks the key, so tests bind a fake ClaudeClient and never call the API.

**Upload hardening.** Every admin upload goes through Livewire's temporary-upload endpoint. [config/livewire.php](config/livewire.php) wraps it with `EnsureCmsUser`, because the signed URL can be obtained anonymously, and with `SanitizeUploadedImages`, which strips EXIF/GPS by re-encoding via [ImageSanitizer](app/Support/ImageSanitizer.php). Keep both in place when changing upload code.

**Roles and authorization.** [UserRole](app/Enums/UserRole.php) has two values, `site_admin` and `content_editor`. Only Site Admins can publish or manage users. Every model has a policy in `app/Policies`. Pages are soft-deleted and activity-logged.

**Contact form.** `POST /contact-message` is rate limited (`throttle:contact`, defined in AppServiceProvider). Messages are always saved to `contact_messages`. Email goes to `CONTACT_EMAIL`, or to Site Admins if that is empty ([config/site.php](config/site.php)). `SITE_NAME` (the public name) is separate from `APP_NAME` (the CMS name).
