# PlatformAdmin

Platform administration for multi-tenant NataPHP apps, where each user works in one tenant (an organization, a restaurant…) and a few users are platform operators. Package `nataphp/admin`, plugin `PlatformAdmin`, namespace `PlatformAdmin\`.

It has the services the apps already shared, the platform layout and its partials, and the generic pages as controller traits (the routes and the tenant pages stay in each app):

- **Support access** (`Support\SupportAccess`): an operator enters a tenant's own area as one of its owners. Always while the tenant is being set up; once it works, only while an owner allows it, for one of `DURATIONS`. A session lasts `SESSION_MINUTES` at most, never past the authorization, and is checked again on each request.
- **The operator's copy is never saved** (`Support\SupportCopy`, `Support\SupportCopyGuard`): for those requests the operator acts as a marked copy of themselves, with the tenant and the owner role. Saving it would move the operator's own account to the tenant. That happened in acertev on 2026-11-25: a photo uploaded in a support session saved the copy in cascade.
- **Presence** (`Presence\Presence`): `users.last_seen_at`, written at most every `WRITE_MINUTES`, "online" within `ONLINE_MINUTES`.
- **Scheduled task health** (`Health\Heartbeats`): the last run of each cron in `command_runs`, and which ones stopped.
- **The platform's record** (`Audit\PlatformEvents`, table `platform_events`, since 1.1). It holds what the platform did to a tenant, the support access (allowed, withdrawn, started, ended), and every request that changes something during a support session. Each support session also records its kind (`setup` or `consented`), why it ended (`left` or `withdrawn`) and the operator's IP.
- **The platform layout** (`templates/platform_admin_layout.tpl`, since 1.2). It has the menu in sections from the app's configuration, the phone dock, and a header with the theme toggle, the bell and the account menu. The package also ships the partials: confirmation, empty list, presence, pagination and the support banner for the tenant's own area.

Messages are in English, with a Portuguese (pt-PT) translation (`__d('platform_admin', …)`).

---

## Installation

Require the package. The VCS repository goes next to `nataphp/core`'s in the app's `composer.json`:

```json
"repositories": [
    {"type": "vcs", "url": "https://github.com/nataphp/core"},
    {"type": "vcs", "url": "https://github.com/nataphp/admin"}
],
"require": {
    "nataphp/admin": "^1.0"
}
```

Load it in `config/plugins.php`. It has no bootstrap or routes; loading it makes the translations available:

```php
Plugin::load('PlatformAdmin', [
    'path' => ROOT . 'vendor' . DS . 'nataphp' . DS . 'admin' . DS,
    'bootstrap' => false,
    'routes' => false,
]);
```

The tables are in `config/schema/platform_admin.sql`. There are no migrations: copy them into the app's schema, using the app's tenant table and key.

To run the package's tests from the app:

1. Add `"PlatformAdmin\\Test\\": "vendor/nataphp/admin/tests/"` to the app's `autoload-dev`.
2. Add `vendor/nataphp/admin/tests/TestCase` to `phpunit.xml`.

They need no database; the sessions are covered by the app's own tests, with its tables.

## Use

### Support access

Extend `SupportAccess` with what the tenant's words mean in the app:

```php
class SupportAccess extends \PlatformAdmin\Support\SupportAccess {

    const TENANTS = 'Organizations';      // the tenants table (with support_access_until)
    const TENANT_KEY = 'organization_id'; // its key, in support_sessions and users

    public function isOpen($tenant): bool { return $tenant->is_active; }
    public function isDuringSetup($tenant): bool { return empty($tenant->live_at); }
    public function isOperator($user): bool { return (new Policy())->canManagePlatform($user); }

    protected function _actAsOwner($acting, $tenant): void {
        $acting->organization = $tenant;
        $acting->role = User::ROLE_OWNER;
    }

    protected function _notifyOwners($tenant, $session): void { /* bell, email */ }
    protected function _message(string $reason): string { /* the app's wording */ }
    protected function _refuse(string $reason): void { throw new ValidationException($this->_message($reason)); }
}
```

The app keeps the session id in the PHP session under `SupportAccess::SESSION_KEY`. On each request it does three things:
1. It resolves the session with `resolve($user, $sessionId)`.
2. It publishes `actingUser($user, $tenant)` as the authenticated user.
3. It shows a banner while the session runs.

### The copy is never saved

In the user entity:

```php
use PlatformAdmin\Support\SupportCopy;

class User extends Entity {
    use SupportCopy;
}
```

First thing in the users table's `beforeSave()`:

```php
SupportCopyGuard::refuse($entity);
```

The copy also reaches the database through any association that holds the user entity: a file's owner, a record's author. Keep the user's id in those records, never the entity:

```php
$file->owner_model = 'Users';
$file->owner_id = (int)$authUser->id;
```

### Presence

Call `(new Presence())->touch($user)` with the person's own row, before a support session swaps in the copy. Skip the requests the browser makes on its own, such as a notifications poll.

To show it, use `Presence::isOnline($user->last_seen_at)` and `Presence::ago($user->last_seen_at)`.

### The platform's record

The support access records its own events: `allow($tenant, $hours, $owner)`, `withdraw($tenant, $owner)`, `start($operator, $tenant, ['ip' => …])` and `end()`. When the app resolves a running session on a request, it also records the request:

```php
(new PlatformEvents())->recordRequest($session, $user, $tenant, $request->getMethod(), $request->here(false), $request->clientIp());
```

Only `POST`, `PUT`, `PATCH` and `DELETE` are recorded, with the method and the path. The query string is left out, because a search may carry a name. Form data is never recorded.

The app records what its platform area does with `record($event, ['tenant' => …, 'actor' => …, 'detail' => …])`. Events such as a plan or a trial get their labels by extending `labels()`. For display, the class offers:

- `forTenant()`: the latest lines of a tenant, without the requests;
- `forSession()` and `requestCounts()`: what each session did;
- `versionsDuring($session)`: the versions the operator saved meanwhile, by table, from `entity_versions`;
- `page($filters)`: a filtered page for a record screen.

A line never holds contents: the event, who, which tenant, a short detail, and the method and path of a request. The tenant's and the actor's names are copied, and there are no foreign keys, so a line outlives a deleted tenant or user.

Translations are cached by NataPHP (`__nata_core__`, 10 days) and not invalidated when the `.mo` changes. After updating the package on a server that already used it, clear the `nata_platform_admin_*` entries of that cache.

### The platform layout

The app's platform controllers use the trait `Controller\Traits\PlatformArea` and call it before rendering, with the operator and the counts of the menu's badges:

```php
use PlatformAdmin\Controller\Traits\PlatformArea;

class App extends BaseApp {
    use PlatformArea;

    public function beforeRender() {
        parent::beforeRender();
        $this->_platformLayout($this->getAuthUser(), ['tasks' => count((new Heartbeats())->problems())]);
    }
}
```

The view gets the plugin and the layout `platform_admin_layout`. An HTMX request without a layout keeps none. The views stay in the app and fill the blocks `page_title`, `content` and `script`.

The menu and the app's partials come from `Configure::write('PlatformAdmin', ['layout' => …])` (see `View\Layout`):

```php
'layout' => [
    'home' => '/plataforma',
    'logout' => '/sair',
    'tenantKey' => 'organization_id',   // the account menu links to tenantHome when the operator has a tenant
    'tenantHome' => ['url' => '/gestao', 'label' => 'Gestão', 'icon' => 'fa-calendar-days'],
    'partials' => [
        'head' => 'shared/_head.tpl',       // <head> contents: CSS, fonts, theme script
        'brand' => 'shared/_logo.tpl',      // receives class='text-2xl'
        'bell' => 'shared/_notify_bell.tpl', // optional; receives bell_size='btn-sm'
        'scripts' => 'shared/_platform_scripts.tpl', // htmx, the theme toggle, the #confirm-modal
    ],
    'menu' => [
        ['items' => [
            ['label' => 'Painel', 'url' => '/plataforma', 'icon' => 'fa-house', 'controller' => 'dashboard', 'dock' => 'Painel'],
        ]],
        ['title' => 'Operação', 'items' => [
            ['label' => 'Tarefas', 'url' => '/plataforma/tarefas', 'icon' => 'fa-heart-pulse', 'controller' => 'tasks', 'badge' => 'tasks', 'dock' => 'Tarefas'],
            ['label' => 'Flyer', 'url' => '/plataforma/flyer', 'icon' => 'fa-file-image', 'external' => true],
        ]],
    ],
],
```

An item is active when its `controller` (one or a list) is the current one. The first four items with a `dock` label go to the phone dock, followed by "More". The app's script drives the theme toggle (`[data-theme-toggle]`) and the confirmation dialog (`#confirm-modal`, `[data-confirm-question]`, `[data-confirm-ok]`). Its Tailwind build must scan the package: `@source "./vendor/nataphp/admin/templates/**/*.tpl";`.

**Partials**, in a view rendered with the plugin:

- `{include file='PlatformAdmin/_empty.tpl' icon='fa-store' title='…' text='…'}`, with optional `action_url` and `action_label`;
- `{include file='PlatformAdmin/_presence.tpl' presence_user=$user}`, where the user entity provides `is_online`, `last_seen_ago` and `last_login_label`;
- `{include file='PlatformAdmin/_pagination.tpl' url='/plataforma/registo' query=$page_query target='#event-results'}`. It also takes `$page` and `$pages`, and `param` for the page parameter, `pagina` by default.

**The support banner** goes in the tenant's own layout, which is not rendered with the plugin. Pass the path to the view:

```php
'support_banner' => $session ? [
    'template' => Templates::path(Templates::SUPPORT_BANNER),
    'tenant_name' => $tenant->name,
    'until' => $support->label($support->endsAt($session)),
    'end_url' => '/plataforma/organizacoes/support_end',
] : null,
```

```smarty
{if $support_banner}{include file=$support_banner.template}{/if}
```

**Replacing a template.** A view rendered with the plugin searches the app's folders first, then the package's. An app file with the same name replaces the package's, for example `templates/http/Platform/platform_admin_layout.tpl` or `templates/PlatformAdmin/_empty.tpl`. The package's names are its own for this reason: an app file with a common name on the way up, such as `templates/http/layout.tpl`, would win. A layout's name cannot have a folder, because the view keeps only the file name. `Templates::path()` looks for the app's copy the same way.

### Pages and actions (since 1.3)

Controller traits for the app's platform controllers. The routes stay in the app.

| Trait | What it gives | The app writes |
|---|---|---|
| `TasksPage` | `index()`: the scheduled tasks | `_heartbeats()` |
| `EventsPage` | `index()`: the record, with filters and HTMX pages | `_platformEvents()` |
| `SupportActions` | `support($id)`, `supportEnd()` and `_supportState($tenant, $isOwn)` for the tenant's page | `_supportAccess()`, `_supportEvents()`, `_supportTenant($id)` |
| `HealthCheck` | `_healthResponse($heartbeats)`: the text of the health URL, with 200 or 503 | the public action |

The pages render the package's views (`templates/http/Platform/PlatformAdmin/`). An app replaces one with a file of the same name in `templates/http/Platform/PlatformAdmin/`.

`SupportActions::_supportRefusals()` lists the exceptions that mean "refused", so their message is shown. By default that is the package's `SupportAccessException`. An app whose `_refuse()` throws its own exception adds it there.

On the tenant's page, use the cards:

```smarty
{include file='PlatformAdmin/_support_card.tpl'}   {* $support = $this->_supportState($tenant, $isOwn) *}
{include file='PlatformAdmin/_events_card.tpl'}    {* $events = $platformEvents->rows($platformEvents->forTenant($id, 8)), $events_url *}
```

What these pages call the tenant comes from `Settings`: the table, the filter's parameter, the labels, the URLs of the tenant's page, its area and the support actions, the tables' names in "What was done", and the title suffix. See the docblock of `PlatformAdmin\Settings`.

An app changes the wording by extending its classes:
- `SupportAccess::_statusMessage()` for the support state;
- `PlatformEvents::kinds()` for the groups of the filter;
- `labels()` for its own events.

### Scheduled task health

Extend `Heartbeats` with `COMMANDS`:

```php
const COMMANDS = [
    'notify_worker' => ['label' => 'Envio das notificações (a cada minuto)', 'max_minutes' => 10],
    'holidays' => ['label' => 'Fechos dos feriados (anual)', 'max_minutes' => null],
];
```

Each command calls `started()` and `finished($name, $success, $message)`, usually from the app's `Command\App`. The platform shows `report()`, and a health URL answers 503 with `problems()`.
