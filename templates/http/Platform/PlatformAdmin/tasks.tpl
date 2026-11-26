{* The scheduled tasks (PlatformAdmin\Controller\Traits\TasksPage). *}
{block name='page_title'}{'Scheduled tasks'|__d:'platform_admin'}{/block}

{block name='content'}
<div class="flex flex-col gap-4 max-w-3xl">
    <p class="text-sm text-base-content/70">
        {'The last run of each command of the cron.'|__d:'platform_admin'}
        {if $health_url}
            {assign var='health_url_safe' value=$health_url|escape}
            {assign var='health_link' value='<a href="'|cat:$health_url_safe|cat:'" class="link" target="_blank" rel="noopener">'|cat:$health_url_safe|cat:'</a>'}
            {'An external monitor (UptimeRobot, Better Stack…) can watch {0}: it answers 503 when one is missing.'|__d:'platform_admin':$health_link}
        {/if}
    </p>
    <ul class="list bg-base-100 border border-base-300 rounded-box">
        {foreach $rows as $row}
            <li class="list-row items-start">
                <span class="mt-1">
                    {if $row.problem}<i class="fa-solid fa-circle-exclamation text-error"></i>{elseif $row.run}<i class="fa-solid fa-circle-check text-success"></i>{else}<i class="fa-regular fa-circle text-base-content/40"></i>{/if}
                </span>
                <div class="min-w-0">
                    <div class="font-medium">{$row.label|escape}</div>
                    <div class="text-xs text-base-content/60"><code>{$row.name|escape}</code>{if $row.last_success_label} · {'last success on {0}'|__d:'platform_admin':$row.last_success_label|escape}{/if}</div>
                    {if $row.problem}<div class="text-sm text-error">{$row.problem|escape}</div>{/if}
                    {if $row.run && $row.run->message}<div class="text-xs text-base-content/70 break-words">{$row.run->message|escape}</div>{/if}
                </div>
            </li>
        {/foreach}
    </ul>
</div>
{/block}
