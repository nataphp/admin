{* The banner of a support session, for the tenant's own layouts (PlatformAdmin\View\Templates::SUPPORT_BANNER).
   Expects $support_banner with tenant_name, until (a time label) and end_url (POST, ends the session), and
   $csrfToken. *}
{assign var='support_banner_tenant' value=$support_banner.tenant_name|escape}
{assign var='support_banner_until' value=$support_banner.until|escape}
<form method="post" action="{$support_banner.end_url|escape}" class="flex flex-wrap items-center gap-x-3 gap-y-2 mb-4 px-4 py-2.5 rounded-box bg-warning text-warning-content text-sm" role="status">
    <input type="hidden" name="_csrfToken" value="{$csrfToken|escape}">
    <i class="fa-solid fa-life-ring"></i>
    <span class="flex-1 min-w-0">{'Support access to <strong>{0}</strong>, until {1}. The owners see that you came in.'|__d:'platform_admin':$support_banner_tenant:$support_banner_until}</span>
    <button type="submit" class="btn btn-sm">{'Leave'|__d:'platform_admin'}</button>
</form>
