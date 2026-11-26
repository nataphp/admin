{* Whether a person is online, or when they were last seen (PlatformAdmin\Presence\Presence). Expects $presence_user
   with is_online, last_seen_ago and, for the hover, last_login_label (virtual fields of the app's user entity). *}
{if $presence_user->is_online}
    <span class="badge badge-success badge-soft badge-xs shrink-0 whitespace-nowrap"><span class="inline-block w-1.5 h-1.5 rounded-full bg-success"></span> {'online'|__d:'platform_admin'}</span>
{else}
    <span class="text-xs text-base-content/60 whitespace-nowrap" title="{'Last login: {0}'|__d:'platform_admin':$presence_user->last_login_label|escape}">{'seen {0}'|__d:'platform_admin':$presence_user->last_seen_ago|escape}</span>
{/if}
