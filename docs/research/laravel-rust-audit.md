---
name: laravel-rust-audit
description: What Laravel Rust (beta, `laravel-rust` 0.1.2) supports, compared with what davidharting.com actually uses
status: research
researched: 2026-12-01
---

# Could davidharting.com run on Laravel Rust?

A launch-day audit of [Laravel Rust](https://laravel.com/rust), the Rust framework the Laravel team released in
beta on **2026-12-01**, compared with what this app uses today (from `composer.json`, `package.json`,
`render.yaml`, `Dockerfile`, `routes/`, `app/`, `config/` and `database/`).

How each call is sourced:

- **Docs**: the official docs at `laravel.com/rust/docs/*`. All 68 pages in the docs sidebar were fetched as
  Markdown (`<page>.md`) on 2026-12-01 and searched in full.
- **Source**: the published crates on crates.io (`laravel-rust` 0.1.2 and its `laravel-rust-*` sub-crates at
  `=0.1.2`), downloaded and read. The GitHub repo is [`laravel/rust-framework`](https://github.com/laravel/rust-framework)
  per the crate's `repository` field. **The GitHub API and github.com HTML returned 403 from this session**, so I
  read the crate tarballs plus raw files on `raw.githubusercontent.com`, not repo history, issues or tags.
- **Blog**: laravel.com/blog posts dated 2026-12-01.
- **Inferred**: my reading of source code where no doc says it. These are marked _(inferred from source)_.

Not it: `portside-labs/laravel-rust` and `advancedynamic/rustlavel` are unrelated projects that use the name. I did
not examine them. The official crate is [`laravel-rust`](https://crates.io/crates/laravel-rust), owned by the
`laravel/rust-framework` repo.

## Summary

**Verdict: nothing moves over as-is. Moving means rewriting the whole site in Rust, and four parts of it have no
first-party equivalent today.** Laravel Rust is a new framework with the same ideas as Laravel, not a runtime for
PHP code. Every controller, model, view, test and migration would be rewritten. The claim
"[near feature parity to Laravel PHP](https://laravel.com/blog/introducing-laravel-for-rust)" applies to the
framework, not to the package ecosystem this site relies on.

I mapped 47 things the site uses: **31 supported**, **12 with a substitute** (a third-party crate or code we
would write), and **4 gaps**. Counting rows undersells the gaps, though, because those four are most of the
site's interactive and admin surface:

1. **Filament admin panel** (8 resources). There is no Rust Filament yet. The Filament site says only
   "[We're building Filament for Rust. More soon.](https://filamentphp.com/rust)", with no date or feature list.
2. **Livewire 4** (memories editor with autosave, offline state and photo uploads, memory reactions, word
   practice). Laravel Rust has no Livewire. Its interactive story is
   [Inertia (React/Vue/Svelte)](https://laravel.com/rust/docs/inertia), or
   [Jinja templates with fragment rendering, "pair[ed] with tools like HTMX"](https://laravel.com/rust).
3. **Passport, the OAuth 2.1 authorization server** behind `/mcp/admin`. Laravel Rust has session auth,
   [hand-written bearer-token request guards](https://laravel.com/rust/docs/authentication#stateless-authentication),
   and [social login](https://laravel.com/rust/docs/social-login) (where it acts as an OAuth _client_). It cannot
   act as an OAuth server.
4. **`laravel/mcp`** (the public `/mcp` and the admin `/mcp/admin`, 19 tools). No docs page mentions MCP. The
   official MCP Rust SDK, [`rmcp`](https://crates.io/crates/rmcp), exists but has no Laravel integration.

What does carry over cleanly: routing, policies, the database queue and worker, mail notifications, console
commands, S3/R2 disks with temporary URLs, the HTTP client, head metadata, Postgres, generated columns, and running
on Render as a binary in a container.

**Stability:** "Laravel for Rust is currently in beta. Releases before 1.0 may include breaking changes to APIs and
configuration" ([installation](https://laravel.com/rust/docs/installation)). Laravel "plan[s] to call it stable after
about six to eight weeks of feedback", so roughly mid-to-late January 2027
([Aaron Francis, 2026-12-01](https://laravel.com/blog/laravel-rust-and-laravel-cloud-for-every-framework)).
Taylor Otwell says "the small gaps that remain will be closed within the coming weeks"
([2026-12-01](https://laravel.com/blog/introducing-laravel-for-rust)). Three versions shipped in three days
(0.1.0 on 11-29, 0.1.1 on 11-30, 0.1.2 on 12-01, per the
[crates.io API](https://crates.io/api/v1/crates/laravel-rust/versions)).

---

## The table

Status key: **supported** = a first-party Laravel Rust feature covers it. **substitute exists** = no first-party
feature, but a documented framework primitive or an existing crate gets there with our own code. **gap** = nothing
first-party, and the substitute is a large build.

"Supported" means the capability exists. Our code still has to be rewritten in Rust either way.

### Web, views and frontend

| What the site uses | Where | Status | Source |
| --- | --- | --- | --- |
| Routing, named routes, route model binding, `whereNumber`/`whereIn`, redirects, route-level `->can()` | `routes/web.php` | **supported** | [routing](https://laravel.com/rust/docs/routing), [authorization](https://laravel.com/rust/docs/authorization); `route!(posts::show, &post)` URLs are compile-checked ([blog](https://laravel.com/blog/introducing-laravel-for-rust)) |
| Blade views and `<x-...>` components (`resources/views/components`) | every page | **substitute exists**: Jinja templates via MiniJinja, with layouts and macro components. Every view gets rewritten. | [views](https://laravel.com/rust/docs/views), [templates](https://laravel.com/rust/docs/templates) |
| Tailwind 4 + DaisyUI 5 via Vite | `package.json` | **supported**: `{{ vite(...) }}` in templates. New apps ship with Tailwind and Vite Plus. DaisyUI is a Tailwind plugin, so it doesn't depend on the backend. | [templates#assets-with-vite](https://laravel.com/rust/docs/templates#assets-with-vite), [installation](https://laravel.com/rust/docs/installation) |
| Livewire 4: `Memories\Editor` (autosave, `wire:offline`, `WithFileUploads`), `Memories\Reactions`, `Words\Practice` | `app/Livewire` | **gap**. No Livewire, and no docs page mentions it. The documented options are an Inertia rewrite (React/Vue/Svelte, with deferred, live and polled props) or server-rendered fragments plus HTMX. | [inertia](https://laravel.com/rust/docs/inertia), [views#rendering-fragments](https://laravel.com/rust/docs/views#rendering-fragments), [FAQ on laravel.com/rust](https://laravel.com/rust) |
| Alpine.js (`resources/js/*.js`, `x-data` in components) | memories, words | **supported**: it's plain JS and runs under any template served by Vite. Livewire bundles Alpine today, so it would need to be installed separately. | [templates](https://laravel.com/rust/docs/templates) |
| Filament 5 admin panel: Creators, Media, MediaEvents, Notes, Pages, Words, OAuthClients, OAuthTokens | `app/Filament` | **gap**. "We're building Filament for Rust. More soon." No date or scope given. The [packages guide](https://laravel.com/rust/docs/packages) describes "a full admin panel with its own routes, views, and database tables" as possible, but none exists. | [filamentphp.com/rust](https://filamentphp.com/rust) |
| `laravel/head` (`withHead(title:, description:, robots:)`) | routes | **supported**: route and page head metadata, Open Graph, structured data | [head](https://laravel.com/rust/docs/head) |
| Markdown responses (`spatie/laravel-markdown-response`, which uses `league/html-to-markdown`) | notes, pages, media, home | **substitute exists**: `request.prefers(...)` content negotiation (the docs' own example serves Markdown to agents) plus an HTML-to-Markdown crate such as [`htmd`](https://crates.io/crates/htmd) | [requests#content-negotiation](https://laravel.com/rust/docs/requests#content-negotiation) |
| `Str::markdown` (CommonMark) for notes, words, pages | `app/Models` | **substitute exists**: no Markdown helper in [strings](https://laravel.com/rust/docs/strings). Render with a crate such as [`comrak`](https://crates.io/crates/comrak) and emit with `Html::raw`. | [responses](https://laravel.com/rust/docs/responses) |
| Atom feed (`spatie/laravel-feed`, `Route::feeds()`, `Note implements Feedable`) | `/feed` | **substitute exists**: no feed feature. Use [`atom_syndication`](https://crates.io/crates/atom_syndication) or a template. | n/a (not in any docs page) |
| CSRF, trusted proxies (Render TLS), `trimStrings` except passwords, rate limiting (`throttle:60,1`) | `bootstrap/app.php`, `routes/ai.php` | **supported**: `TrimStrings` skips passwords by default | [csrf](https://laravel.com/rust/docs/csrf), [middleware](https://laravel.com/rust/docs/middleware), [deployment#behind-a-load-balancer](https://laravel.com/rust/docs/deployment#behind-a-load-balancer), [rate-limiting](https://laravel.com/rust/docs/rate-limiting) |
| Feature flag `features.public_registration` (env-backed config) | `config/features.php` | **supported** | [configuration](https://laravel.com/rust/docs/configuration), [feature-flags](https://laravel.com/rust/docs/feature-flags) |

### Auth

| What the site uses | Where | Status | Source |
| --- | --- | --- | --- |
| Breeze session auth: login, logout, password reset, email verification, confirm password, profile update/delete | `routes/auth.php` | **supported** as building blocks, with no starter scaffolding: "leaving login, registration, and logout routes up to your application" | [authentication](https://laravel.com/rust/docs/authentication), [passwords](https://laravel.com/rust/docs/passwords), [verification](https://laravel.com/rust/docs/verification) |
| Existing users' bcrypt `$2y$` hashes | `users.password` | **supported**: "`check` also verifies `$2a$` and `$2b$`" and writes `$2y$`. The core crate's tests use a `PHP_2Y` fixture. | [hashing](https://laravel.com/rust/docs/hashing); `laravel-rust-core` 0.1.2 `src/hash/tests.rs` |
| `administrate` gate plus 11 policies, used by routes, Blade, Filament and MCP tools | `app/Policies`, `AppServiceProvider` | **supported**: policies, `before`, and "abilities that don't involve a specific model … go in their own policy" (the replacement for a bare gate) | [authorization](https://laravel.com/rust/docs/authorization) |
| Passport 13 as an OAuth 2.1 server (`Mcp::oauthRoutes()`, dynamic client registration, `CheckToken::using('mcp:use')`, `auth:api`) | `routes/ai.php` | **gap**. Only `RequestGuard` bearer-token guards (you hash and store the tokens) and social login as an OAuth client. An OAuth server would be hand-built, or use a crate such as [`oxide-auth`](https://crates.io/crates/oxide-auth) (last release 2024-06). | [authentication#stateless-authentication](https://laravel.com/rust/docs/authentication#stateless-authentication), [social-login](https://laravel.com/rust/docs/social-login) |
| `laravel/mcp`: public `/mcp` (4 tools) and admin `/mcp/admin` (15 tools) | `app/Mcp` | **gap** in the framework. Substitute: the official MCP SDK [`rmcp`](https://crates.io/crates/rmcp) (3.12.0, 2026-11-26), mounted as an Axum service. That integration is ours to write. | No docs page mentions MCP. The launch post covers [Laravel Cloud MCP](https://laravel.com/blog/laravel-rust-and-laravel-cloud-for-every-framework), which is a different thing. |

### Data

| What the site uses | Where | Status | Source |
| --- | --- | --- | --- |
| PostgreSQL 17 | Render DB | **supported** (default driver; feature `database-postgres`) | [database](https://laravel.com/rust/docs/database) |
| Eloquent models with enums, JSON, a custom cast (`CardScheduleCast`), relationships, scopes | `app/Models` | **supported**: typed columns, `#[derive(Enum)]`, `db::Json`, `db::Embed` multi-column value objects, `#[belongs_to]`/`#[has_many]`. No lazy loading: you eager-load with `with`. | [models](https://laravel.com/rust/docs/models), [model-relationships](https://laravel.com/rust/docs/model-relationships) |
| Existing schema owned by 53 PHP migrations | `database/migrations` | **substitute exists**. Models map existing tables by name or `#[model(table = "...")]`. Compile-time checks run against the Rust struct, not a live DB. To adopt the schema, `schema:dump` writes `database/schema/postgres-schema.sql`, which `migrate` loads into a fresh DB before newer migrations. Rust's `migrations` table has the same shape as PHP's (`id`, `migration`, `batch`) _(inferred from source)_. I did not verify how `migrate` treats rows PHP recorded with no matching `.rs` file. | [models](https://laravel.com/rust/docs/models), [migrations#squashing-migrations](https://laravel.com/rust/docs/migrations#squashing-migrations); `laravel-rust-database` 0.1.2 `src/db/migrations.rs` |
| Versioned Postgres views (`database/views/{view}/{version}.sql` + `DatabaseView::apply`) | `media_tracking_summary` | **substitute exists**: the schema builder has no view API (only `schema().views()` to inspect), but migrations can run raw SQL (`tx.query(sql).statement()`). The SQL files could be embedded at compile time. | [migrations](https://laravel.com/rust/docs/migrations), [schema#inspecting-the-schema](https://laravel.com/rust/docs/schema#inspecting-the-schema) |
| Stored generated column (`flashcards.learning_status … GENERATED ALWAYS AS … STORED`) | migration 2026-11-18 | **supported**: `.stored_as(expr)`. Raw SQL also works. | [schema#generated-columns](https://laravel.com/rust/docs/schema#generated-columns) |
| Query objects with `LIKE` search (`app/Queries`) | notes, words, media | **supported**: query builder, raw `db::query!` with bound captures, pagination | [queries](https://laravel.com/rust/docs/queries), [pagination](https://laravel.com/rust/docs/pagination) |
| Factories and seeders (`RUN_DEV_SEEDER` in previews) | `database/` | **supported** | [factories](https://laravel.com/rust/docs/factories), [seeding](https://laravel.com/rust/docs/seeding) |
| Database cache and database sessions | `render.yaml` env | **supported**: both are first-party drivers. `session::table!()` creates the same `sessions` columns. | [cache](https://laravel.com/rust/docs/cache), [session](https://laravel.com/rust/docs/session) |

### Background work, mail and integrations

| What the site uses | Where | Status | Source |
| --- | --- | --- | --- |
| Database queue + `queue:work --tries=3 --backoff=30` worker; jobs `ProcessMemoryPhoto`, `SendMemoryEmail`, `SendShareNotificationsIfNeeded` | worker service | **supported**: `database` is the default connection, `#[job(tries = 3)]`, backoff, failed jobs | [queues](https://laravel.com/rust/docs/queues) |
| Mail notifications (`MonthOpened`, `Nudge`, `Revealed`, `Welcome`) | `app/Notifications` | **supported**: mail, SMS and Slack channels | [notifications](https://laravel.com/rust/docs/notifications) |
| MailerSend mail driver | `MAIL_MAILER=mailersend` | **substitute exists**: only `resend`, `ses` and `log` transports ship. "Laravel does not bundle an SMTP transport". You write a custom transport against MailerSend's API, or switch providers. | [mail](https://laravel.com/rust/docs/mail), [mail#writing-a-transport](https://laravel.com/rust/docs/mail#writing-a-transport) |
| Artisan commands: `memories:send-emails`, `memories:add-participant`, `users:add`, `mcp:issue-token`, `media:import-*` | `app/Console/Commands` | **supported** | [console](https://laravel.com/rust/docs/console) |
| Render cron jobs that each run one command (`0 14 * * *` memories emails; hourly and daily backups) | `render.yaml` | **supported**: the binary runs any command (`./app memories:send-emails`). An in-code scheduler with `schedule:run` also exists. | [deployment](https://laravel.com/rust/docs/deployment), [scheduling](https://laravel.com/rust/docs/scheduling) |
| `spatie/laravel-backup` (`backup:run --only-db`, `backup:clean`, to R2) | cron | **substitute exists**: no backup feature. A console command can run `pg_dump` with `process::run` and upload it with `storage`. | [processes](https://laravel.com/rust/docs/processes), [filesystem](https://laravel.com/rust/docs/filesystem) |
| Cloudflare R2 through the S3 driver: `r2-public` (CDN URL) and `r2-private` disks | `config/filesystems.php` | **supported**: "The `s3` disk works with any S3-compatible service, including Cloudflare R2". `S3Disk` takes `.endpoint`, `.public_url`, `.path_style`. | [filesystem#s3-compatible-disks](https://laravel.com/rust/docs/filesystem#s3-compatible-disks) |
| `temporaryUrl()` for private photos and file shares | `MemoryPhotoController`, `FileShareController` | **supported**: `storage::temporary_url`, presigned on S3 | [filesystem#temporary-urls](https://laravel.com/rust/docs/filesystem#temporary-urls) |
| Signed routes (email verification) | `routes/auth.php` | **supported** | [urls#signed-urls](https://laravel.com/rust/docs/urls#signed-urls) |
| File uploads (fileshare form; Livewire photo uploads, 25 MB limit) | | **supported**: `UploadedFile` on validated structs, plus `temporary_upload_url` for direct-to-bucket uploads | [requests#retrieving-uploaded-files](https://laravel.com/rust/docs/requests#retrieving-uploaded-files), [filesystem](https://laravel.com/rust/docs/filesystem) |
| Photo processing: `vipsthumbnail`/`vipsheader` through `Process::timeout()->env()->run([...])` (`exiftool` is test-only) | `app/Support/Vips` | **supported**: `process::run([...])` with arguments as an array (no shell), timeouts, env | [processes](https://laravel.com/rust/docs/processes) |
| Telegram bot webhook (`nutgram/laravel`, commands, `OnlyDavidMiddleware`) | `routes/api.php`, `routes/telegram.php` | **substitute exists**: no Telegram support. A plain POST route plus the HTTP client works, or the community crate [`teloxide`](https://crates.io/crates/teloxide) (last release 2025-07). Laravel's new [Converse](https://laravel.com/blog/laravel-rust-and-laravel-cloud-for-every-framework) supports Telegram, but it is PHP-only. | [routing](https://laravel.com/rust/docs/routing), [http-client](https://laravel.com/rust/docs/http-client) |
| Guzzle / `Http::` client (Merriam-Webster lookups) | `app/Clients/MerriamWebster` | **supported**, with test fakes | [http-client](https://laravel.com/rust/docs/http-client) |
| CSV imports (`league/csv`: Goodreads, Sofa) | `app/Actions` | **substitute exists**: any crate works ("General-purpose Rust crates … work in any application"), e.g. [`csv`](https://crates.io/crates/csv) | [packages](https://laravel.com/rust/docs/packages) |
| Broadcasting (`BROADCAST_DRIVER=log`, default `channels.php`; effectively unused) | | **supported** (Reverb in Rust is included) | [broadcasting](https://laravel.com/rust/docs/broadcasting), [websockets](https://laravel.com/rust/docs/websockets) |

### Tests, runtime and deployment

| What the site uses | Where | Status | Source |
| --- | --- | --- | --- |
| Pest 5 feature tests (171 files; 15 touch Livewire or Filament), parallel per-process `laravel_test_N` DBs, TIA | `tests/` | **substitute exists**: `#[laravel::test]` with HTTP, JSON, view, head and Inertia assertions, fakes and time travel. Each test borrows `laravel_test_N` and runs in a rolled-back transaction, in parallel. All tests get rewritten, and nothing tests Livewire or Filament. | [testing](https://laravel.com/rust/docs/testing) |
| Octane on FrankenPHP | `render.yaml` `dockerCommand` | **supported** (replaced): a native async Axum/Tokio server; graceful `SIGTERM` shutdown; `SERVER_HOST=0.0.0.0`, `SERVER_PORT` | [deployment#running-the-server](https://laravel.com/rust/docs/deployment#running-the-server) |
| Docker image on Render (web, worker, 3 crons from one image) | `Dockerfile`, `render.yaml` | **supported**: "Deploy it anywhere you run web apps". One release binary with migrations built in, plus `public/`, `resources/views/` and `storage/` next to it. No official Dockerfile is documented (no docs page mentions Docker except tracing), so we'd write our own multi-stage build. Cold builds are slower: "a median of about three minutes, against 27 seconds for Laravel PHP" on Cloud. | [deployment](https://laravel.com/rust/docs/deployment), [launch post](https://laravel.com/blog/laravel-rust-and-laravel-cloud-for-every-framework) |
| `preDeployCommand` migrations | `scripts/predeploy.sh` | **supported**: `./app migrate --force` | [deployment#running-migrations](https://laravel.com/rust/docs/deployment#running-migrations) |
| Health check `/healthz` | `bootstrap/app.php` | **supported**: default `/up`, path configurable via `.health("/healthz")` | [routing#the-health-route](https://laravel.com/rust/docs/routing#the-health-route) |
| JSON logs to stderr (`stderr-json`) | `render.yaml` | **supported**: `LOG_CHANNEL=stderr`, `LOG_FORMAT=json` | [logging](https://laravel.com/rust/docs/logging) |
| Dev tooling: Tinker, Pail, Boost, Pint | `require-dev` | **substitute exists**: no REPL. `rustfmt` for formatting. New apps ship `AGENTS.md`/`CLAUDE.md` and `.agents/skills/` instead of Boost. | [development](https://laravel.com/rust/docs/development#project-instructions-and-skills) |

---

## Notes

### Beta status, versions and promises

- "Laravel for Rust is currently in beta. Releases before 1.0 may include breaking changes to APIs and
  configuration." ([installation](https://laravel.com/rust/docs/installation))
- The crate's `UPGRADE.md` says: "Until 1.0, a new minor version, such as 0.2, may change the framework's public
  API … Patch releases, such as 0.1.1, never require changes to your application." (`laravel-rust` 0.1.2 tarball)
- It needs Rust 1.99 or later and edition 2024 ([installation](https://laravel.com/rust/docs/installation);
  `Cargo.toml` `rust-version = "1.99"`).
- Versions: 0.1.0 (2026-11-29), 0.1.1 (2026-11-30), 0.1.2 (2026-12-01)
  ([crates.io](https://crates.io/api/v1/crates/laravel-rust/versions)). License is MIT.
- "Today, Laravel Rust is near feature parity to Laravel PHP, and the small gaps that remain will be closed within
  the coming weeks." (Taylor Otwell, [2026-12-01](https://laravel.com/blog/introducing-laravel-for-rust))
- "we plan to call it stable after about six to eight weeks of feedback … It's new, so you'll hit rough edges."
  (Aaron Francis, [2026-12-01](https://laravel.com/blog/laravel-rust-and-laravel-cloud-for-every-framework))
- **Not verified:** a secondary write-up ([news.sulat.com](https://news.sulat.com/2026/12/02/laravel-rust-guide/))
  quotes Taylor Otwell on X: "There are few more packages we'll be bringing to Laravel Rust in the coming weeks,
  including the AI SDK," citing `x.com/taylorotwell/status/2127840345648136631`. x.com returned HTTP 402 to this
  session, so I could not confirm the text. No laravel.com page names which packages are coming.
- **Filament:** the only first-party statement is the meta description of [filamentphp.com/rust](https://filamentphp.com/rust):
  "We're building Filament for Rust. More soon." No laravel.com blog post or docs page mentions Filament,
  Livewire, Passport, Sanctum or MCP (I searched all 68 docs pages and the four 2026-12-01 posts).
- The app skeleton's README says "For now, the skeleton depends on the framework through sibling paths"
  ([`laravel/rust` README](https://raw.githubusercontent.com/laravel/rust/main/README.md)). The `laravel new --rust`
  CLI path is the supported way to create an app.

### Can a PHP app and a Rust app share the database or sessions?

**The docs don't address it.** No docs page mentions PHP at all, and none of the launch posts discuss running both
side by side. What the source suggests:

- **Same Postgres database: plausible.** Models map any existing table by name, and compile-time checks don't
  need a database ([models](https://laravel.com/rust/docs/models); the `db::query!` macro "doesn't check the SQL
  against your schema when you compile", per [database](https://laravel.com/rust/docs/database)). Both frameworks
  record migrations in a `migrations` table with the same columns _(inferred from source)_. Only one side
  should own migrations.
- **Password hashes: compatible.** Rust verifies PHP's `$2y$` bcrypt hashes and has a test for exactly that.
- **`APP_KEY` and encryption: likely compatible.** Both use the `base64:` key format and default to `AES-256-CBC`
  ([encryption](https://laravel.com/rust/docs/encryption)). Rust's encrypter emits an `iv`/`value`/`mac`/`tag`
  envelope with an HMAC-SHA256 MAC, which looks like PHP's _(inferred from source, `laravel-rust-core`
  `src/crypt/mod.rs`; not tested)_.
- **Sessions: not shareable as shipped** _(inferred from source)_. The `sessions` table has the same columns, but
  Rust stores the payload as plain JSON (`serde_json::to_string`, in `laravel-rust-http` `src/session/middleware.rs`).
  PHP Laravel 13 serializes with PHP `serialize()` by default and base64-encodes the payload in the database handler
  ([`Store.php`](https://github.com/laravel/framework/blob/13.x/src/Illuminate/Session/Store.php),
  [`DatabaseSessionHandler.php`](https://github.com/laravel/framework/blob/13.x/src/Illuminate/Session/DatabaseSessionHandler.php)).
  Rust supports [custom session stores](https://laravel.com/rust/docs/session), so a bridge could be written, but
  nothing is provided.
- **Queues: not shareable** _(inferred from source)_. Rust's job payload is its own JSON shape (`version`, `id`,
  `job`, `data`, …, in `laravel-rust-queue` `src/queue/payload.rs`), not PHP's serialized command. Each side needs
  its own `jobs` table or queue name.
- **None of this is Laravel Cloud–only.** The Cloud-only pieces are managed queues ("only Laravel Rust works with
  managed queues", among Rust frameworks on Cloud), managed Reverb, and the Cloud scheduler
  ([launch post](https://laravel.com/blog/laravel-rust-and-laravel-cloud-for-every-framework),
  [queues](https://laravel.com/rust/docs/queues), [deployment](https://laravel.com/rust/docs/deployment)). The site
  needs none of them.

### What a move would actually look like

If we ever do this, a gradual path fits better than a big-bang port. Point a Rust service at the same Postgres,
keep PHP owning migrations, and route a read-only slice (for example `/notes`, `/pages`, `/media`) to it. Separate
sessions and queues are fine for logged-out pages. The memories app, words practice, the admin panel and the MCP
servers stay on PHP until Filament for Rust and some MCP/OAuth story exist. This is my suggestion, not anything
Laravel documents.

### What I could not verify

- The GitHub repos (`laravel/rust-framework`, `laravel/rust`) through the API or github.com HTML (403 from this
  session). I could not read commit history, issues, roadmap labels or release notes beyond the crate tarballs.
- The X post about "more packages … including the AI SDK" (x.com returned 402).
- How `migrate` behaves when the `migrations` table already holds rows recorded by PHP with no matching `.rs`
  file.
- Whether Rust's encrypted cookies or values actually decrypt in PHP and back. The envelope looks the same, but I
  didn't test it.
- Any date or scope for Filament for Rust.

---

## Sources

Laravel Rust (first-party):

- Product page: <https://laravel.com/rust>
- Docs (all 68 sidebar pages fetched as `.md` on 2026-12-01), including
  [installation](https://laravel.com/rust/docs/installation), [deployment](https://laravel.com/rust/docs/deployment),
  [development](https://laravel.com/rust/docs/development), [authentication](https://laravel.com/rust/docs/authentication),
  [authorization](https://laravel.com/rust/docs/authorization), [views](https://laravel.com/rust/docs/views),
  [templates](https://laravel.com/rust/docs/templates), [inertia](https://laravel.com/rust/docs/inertia),
  [models](https://laravel.com/rust/docs/models), [migrations](https://laravel.com/rust/docs/migrations),
  [schema](https://laravel.com/rust/docs/schema), [database](https://laravel.com/rust/docs/database),
  [queues](https://laravel.com/rust/docs/queues), [scheduling](https://laravel.com/rust/docs/scheduling),
  [mail](https://laravel.com/rust/docs/mail), [notifications](https://laravel.com/rust/docs/notifications),
  [filesystem](https://laravel.com/rust/docs/filesystem), [processes](https://laravel.com/rust/docs/processes),
  [http-client](https://laravel.com/rust/docs/http-client), [head](https://laravel.com/rust/docs/head),
  [session](https://laravel.com/rust/docs/session), [encryption](https://laravel.com/rust/docs/encryption),
  [hashing](https://laravel.com/rust/docs/hashing), [testing](https://laravel.com/rust/docs/testing),
  [packages](https://laravel.com/rust/docs/packages), [requests](https://laravel.com/rust/docs/requests),
  [logging](https://laravel.com/rust/docs/logging)
- Crate: <https://crates.io/crates/laravel-rust> (0.1.2), docs.rs: <https://docs.rs/laravel-rust/0.1.2/laravel/>,
  repo: <https://github.com/laravel/rust-framework>, app skeleton: <https://github.com/laravel/rust>
- Sub-crates read at `=0.1.2`: `laravel-rust-core`, `laravel-rust-http`, `laravel-rust-database`,
  `laravel-rust-queue`, `laravel-rust-schedule`

Laravel blog (all 2026-12-01):

- Introducing Laravel Rust (Taylor Otwell): <https://laravel.com/blog/introducing-laravel-for-rust>
- Laravel Rust is here, and Laravel Cloud now runs your framework (Aaron Francis):
  <https://laravel.com/blog/laravel-rust-and-laravel-cloud-for-every-framework>
- A letter to the Laravel community (Taylor Otwell): <https://laravel.com/blog/a-letter-to-the-laravel-community>
- Benchmarks: <https://laravel.com/blog/laravel-rust-benchmark>

Other first-party:

- Filament for Rust: <https://filamentphp.com/rust>
- Laravel PHP 13 session store: <https://github.com/laravel/framework/blob/13.x/src/Illuminate/Session/Store.php>

Third-party crates named as substitutes (crates.io, checked 2026-12-01): [`rmcp`](https://crates.io/crates/rmcp),
[`oxide-auth`](https://crates.io/crates/oxide-auth), [`teloxide`](https://crates.io/crates/teloxide),
[`atom_syndication`](https://crates.io/crates/atom_syndication), [`comrak`](https://crates.io/crates/comrak),
[`htmd`](https://crates.io/crates/htmd), [`csv`](https://crates.io/crates/csv).

Secondary (used only for leads): [news.sulat.com](https://news.sulat.com/2026/12/02/laravel-rust-guide/),
[laravel-news.com](https://laravel-news.com/laravel-rust).
