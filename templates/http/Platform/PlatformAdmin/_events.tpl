{* A page of the platform's record (HTMX, #event-results). *}
<div id="event-results" class="flex flex-col gap-3">
    <p class="text-xs text-base-content/60 px-1">{if $total == 1}{'1 line'|__d:'platform_admin'}{else}{'{0} lines'|__d:'platform_admin':$total}{/if}</p>
    {if $rows}
        <div class="card bg-base-100 border border-base-300">
            <ul class="list">
                {foreach $rows as $row}
                    <li class="list-row items-start gap-3">
                        <span class="text-xs text-base-content/60 tabular-nums w-24 shrink-0 pt-0.5">{$row.line->when_label|escape}</span>
                        <div class="list-col-grow min-w-0 flex flex-col gap-0.5">
                            <span class="text-sm">
                                {$row.label|escape}{if $row.detail}<span class="text-base-content/60"> · {$row.detail|escape}</span>{/if}
                            </span>
                            {if $row.line->path}<span class="text-xs font-mono truncate" title="{$row.line->path|escape}">{$row.line->method|escape} {$row.line->path|escape}</span>{/if}
                            <span class="text-xs text-base-content/60">
                                {if $row.line->tenant_id}
                                    {if $row.line->tenant_name}{assign var='event_tenant' value=$row.line->tenant_name}{elseif $tenant_settings.label}{assign var='event_tenant' value=$tenant_settings.label|cat:' '|cat:$row.line->tenant_id}{else}{assign var='event_tenant' value='#'|cat:$row.line->tenant_id}{/if}
                                    {if $tenant_settings.view}<a href="{$tenant_settings.view|replace:'{id}':$row.line->tenant_id|escape}" class="link link-hover">{$event_tenant|escape}</a>{else}{$event_tenant|escape}{/if}
                                {/if}
                                {if $row.line->actor_name} · {$row.line->actor_name|escape}{/if}
                            </span>
                        </div>
                    </li>
                {/foreach}
            </ul>
        </div>
        {include file='PlatformAdmin/_pagination.tpl' url=$events_url query=$page_query target='#event-results'}
    {else}
        <div class="card bg-base-100 border border-base-300">
            {assign var='empty_title' value='Nothing recorded'|__d:'platform_admin'}
            {assign var='empty_text' value='Each thing the platform does to an account, and each support access, shows here.'|__d:'platform_admin'}
            {include file='PlatformAdmin/_empty.tpl' icon='fa-clipboard-list' title=$empty_title text=$empty_text}
        </div>
    {/if}
</div>
