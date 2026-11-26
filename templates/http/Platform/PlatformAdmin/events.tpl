{* The platform's record (PlatformAdmin\Controller\Traits\EventsPage). *}
{block name='page_title'}{'Record'|__d:'platform_admin'}{/block}

{block name='content'}
<div class="flex flex-col gap-4">
    <p class="text-sm text-base-content/60">{if $intro}{$intro|escape}{else}{'What the platform did to each account, and the support access. Never the data: only what, who and when.'|__d:'platform_admin'}{/if}</p>

    <form method="get" action="{$events_url|escape}" class="flex flex-wrap items-center gap-2"
          hx-get="{$events_url|escape}" hx-trigger="change" hx-target="#event-results" hx-swap="outerHTML" hx-push-url="true">
        <select name="{$tenant_settings.param|escape}" class="select select-sm w-full sm:w-64" aria-label="{if $tenant_settings.label}{$tenant_settings.label|escape}{else}{'Account'|__d:'platform_admin'}{/if}">
            <option value="">{if $tenant_settings.all}{$tenant_settings.all|escape}{else}{'All accounts'|__d:'platform_admin'}{/if}</option>
            {foreach $tenant_options as $option_id => $option_name}
                <option value="{$option_id}" {if $filters.tenant == $option_id}selected{/if}>{$option_name|escape}</option>
            {/foreach}
        </select>
        <select name="tipo" class="select select-sm w-auto" aria-label="{'Kind'|__d:'platform_admin'}">
            <option value="">{'Everything'|__d:'platform_admin'}</option>
            {foreach $kind_options as $kind_value => $kind_label}
                <option value="{$kind_value|escape}" {if $filters.tipo == $kind_value}selected{/if}>{$kind_label|escape}</option>
            {/foreach}
        </select>
        <label class="flex items-center gap-2 cursor-pointer text-sm">
            <input type="checkbox" name="alteracoes" value="1" class="toggle toggle-primary toggle-sm" {if $filters.alteracoes}checked{/if}>
            <span>{'With the changes during support'|__d:'platform_admin'}</span>
        </label>
        <noscript><button type="submit" class="btn btn-sm">{'Filter'|__d:'platform_admin'}</button></noscript>
    </form>

    {include file='_events.tpl'}
</div>
{/block}
