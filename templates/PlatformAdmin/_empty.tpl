{* Empty state of a list. Expects $icon (Font Awesome class), $title and $text; optional $action_url and $action_label. *}
<div class="flex flex-col items-center gap-2 px-6 py-10 text-center">
    <span class="w-12 h-12 rounded-full bg-base-200 text-base-content/40 flex items-center justify-center"><i class="fa-solid {$icon|escape} text-lg"></i></span>
    <p class="font-medium">{$title|escape}</p>
    {if $text|default:''}<p class="text-sm text-base-content/60 max-w-sm">{$text|escape}</p>{/if}
    {if $action_url|default:''}<a href="{$action_url|escape}" class="btn btn-primary btn-sm mt-2"><i class="fa-solid fa-plus"></i> {$action_label|escape}</a>{/if}
</div>
