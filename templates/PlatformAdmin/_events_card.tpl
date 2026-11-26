{* The latest lines of a tenant's record, on its page in the platform. Expects $events (PlatformEvents::rows()) and
   $events_url (the record filtered by this tenant). *}
<div class="card bg-base-100 border border-base-300 scroll-mt-24" id="registo">
    <div class="card-body gap-3">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-xl">{'Record'|__d:'platform_admin'}</h2>
            <a href="{$events_url|escape}" class="link link-hover text-sm">{'See all'|__d:'platform_admin'}</a>
        </div>
        {if $events}
            <ul class="text-sm flex flex-col gap-1.5">
                {foreach $events as $row}
                    <li class="flex flex-col">
                        <span>{$row.label|escape}{if $row.detail}<span class="text-base-content/60"> · {$row.detail|escape}</span>{/if}</span>
                        <span class="text-xs text-base-content/60">{$row.line->when_label|escape}{if $row.line->actor_name} · {$row.line->actor_name|escape}{/if}</span>
                    </li>
                {/foreach}
            </ul>
        {else}
            <p class="text-sm text-base-content/60">{'Nothing recorded yet.'|__d:'platform_admin'}</p>
        {/if}
    </div>
</div>
