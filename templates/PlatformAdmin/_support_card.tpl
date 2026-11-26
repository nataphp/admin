{* The support access of a tenant, on its page in the platform (SupportActions::_supportState()). Expects $support
   and $csrfToken. The card has the id "suporte", where leaving a session comes back to. *}
<div class="card bg-base-100 border border-base-300 scroll-mt-24" id="suporte">
    <div class="card-body gap-3">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-xl">{'Support access'|__d:'platform_admin'}</h2>
            {if $support.allowed}<span class="badge badge-success badge-soft">{'Allowed'|__d:'platform_admin'}</span>{else}<span class="badge badge-ghost">{'No access'|__d:'platform_admin'}</span>{/if}
        </div>
        <p class="text-sm text-base-content/70">{$support.status|escape}</p>
        {if $support.allowed}
            <form method="post" action="{$support.action|escape}" class="flex flex-col gap-1">
                <input type="hidden" name="_csrfToken" value="{$csrfToken|escape}">
                <button type="submit" class="btn btn-primary self-start"><i class="fa-solid fa-life-ring"></i> {'Enter'|__d:'platform_admin'}</button>
                <span class="text-xs text-base-content/60">{'For {0} minutes at most, as an owner. The owners are told, and the access is recorded.'|__d:'platform_admin':$support.session_minutes}{if $support.note} {$support.note|escape}{/if}</span>
            </form>
        {/if}
        {if $support.sessions}
            <ul class="text-sm flex flex-col gap-2 pt-2 border-t border-base-300">
                {foreach $support.sessions as $row}
                    <li class="flex flex-col gap-1">
                        <div class="flex flex-wrap items-center justify-between gap-x-2">
                            <span class="font-medium">{$row.session->operator_name|escape}</span>
                            <span class="text-base-content/60">{$row.session->started_label|escape} – {$row.session->ended_label|escape}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1 text-xs">
                            {if $row.kind}<span class="badge badge-ghost badge-sm">{$row.kind|escape}</span>{/if}
                            <span class="text-base-content/60">{$row.end|escape}</span>
                            <span class="text-base-content/60">· {if $row.requests == 0}{'no changes'|__d:'platform_admin'}{elseif $row.requests == 1}{'1 change'|__d:'platform_admin'}{else}{'{0} changes'|__d:'platform_admin':$row.requests}{/if}</span>
                        </div>
                        {if $row.lines || $row.versions}
                            <details class="text-xs">
                                <summary class="cursor-pointer text-base-content/70">{'What was done'|__d:'platform_admin'}</summary>
                                {if $row.versions}<p class="mt-1 text-base-content/70">{'Saved: {0}'|__d:'platform_admin':$row.versions|escape}</p>{/if}
                                {if $row.lines}
                                    <ul class="mt-1 flex flex-col gap-0.5 font-mono">
                                        {foreach $row.lines as $line}<li class="flex gap-2 min-w-0"><span class="text-base-content/50 shrink-0">{$line->time_label|escape}</span><span class="truncate" title="{$line->path|escape}">{$line->method|escape} {$line->path|escape}</span></li>{/foreach}
                                    </ul>
                                {/if}
                            </details>
                        {/if}
                    </li>
                {/foreach}
            </ul>
        {/if}
    </div>
</div>
