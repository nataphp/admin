# PlatformAdmin

Platform administration for multi-tenant NataPHP apps, where each user works in one tenant (an organization, a restaurant…) and a few users are platform operators. Package `nataphp/admin`, plugin `PlatformAdmin`, namespace `PlatformAdmin\`.

This first version has the services the apps already shared, without routes or templates:

- **Support access** (`Support\SupportAccess`): an operator enters a tenant's own area as one of its owners. Always while the tenant is being set up; once it works, only while an owner allows it, for one of `DURATIONS`. A session lasts `SESSION_MINUTES` at most, never past the authorization, and is checked again on each request.
- **The operator's copy is never saved** (`Support\SupportCopy`, `Support\SupportCopyGuard`): for those requests the operator acts as a marked copy of themselves, with the tenant and the owner role. Saving it would move the operator's own account to the tenant. That happened in acertev on 2026-11-25: a photo uploaded in a support session saved the copy in cascade.
- **Presence** (`Presence\Presence`): `users.last_seen_at`, written at most every `WRITE_MINUTES`, "online" within `ONLINE_MINUTES`.
- **Scheduled task health** (`Health\Heartbeats`): the last run of each cron in `command_runs`, and which ones stopped.
- **The platform's record** (`Audit\PlatformEvents`, table `platform_events`, since 1.1). It holds what the platform did to a tenant, the support access (allowed, withdrawn, started, ended), and every request that changes something during a support session. Each support session also records its kind (`setup` or `consented`), why it ended (`left` or `withdrawn`) and the operator's IP.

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

### Scheduled task health

Extend `Heartbeats` with `COMMANDS`:

```php
const COMMANDS = [
    'notify_worker' => ['label' => 'Envio das notificações (a cada minuto)', 'max_minutes' => 10],
    'holidays' => ['label' => 'Fechos dos feriados (anual)', 'max_minutes' => null],
];
```

Each command calls `started()` and `finished($name, $success, $message)`, usually from the app's `Command\App`. The platform shows `report()`, and a health URL answers 503 with `problems()`.
