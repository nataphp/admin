<!DOCTYPE html>
{* The platform area (nataphp/admin, layout 'platform_admin_layout'): the menu in sections on the desktop, the dock
   on the phone, the header with the theme, the bell and the account. What it shows comes from
   PlatformAdmin\View\Layout ($platform); the head, the brand, the bell and the scripts are the app's partials.
   A view fills the blocks page_title, content and script. An app replaces it with its own
   templates/http/Platform/platform_admin_layout.tpl (the app's templates come before the plugin's). *}
<html lang="{$platform.lang|default:'pt-PT'}" data-base-url="{Url->base}" data-theme="light">
    <head>
        {include file=$platform.partials.head}
    </head>
    <body class="bg-base-200 text-base-content antialiased min-h-screen">
        <div id="htmx-indicator" class="fixed top-0 left-0 right-0 z-50 h-0.5 bg-primary origin-left scale-x-0 transition-transform duration-300"></div>

        <div class="drawer lg:drawer-open min-h-screen">
            <input id="platform-drawer" type="checkbox" class="drawer-toggle" aria-hidden="true">

            <div class="drawer-content flex flex-col min-h-screen">
                <header class="sticky top-0 z-20 flex items-center gap-2 px-4 py-2.5 bg-base-100/85 backdrop-blur-md border-b border-base-300 lg:px-6">
                    <label for="platform-drawer" class="btn btn-ghost btn-square btn-sm lg:hidden" aria-label="{'Menu'|__d:'platform_admin'}">
                        <i class="fa-solid fa-bars"></i>
                    </label>
                    <div class="flex-1 min-w-0">
                        <p class="text-[11px] leading-tight text-base-content/50 truncate lg:hidden">{'Platform'|__d:'platform_admin'}</p>
                        <h1 class="text-xl truncate leading-tight">{block name='page_title'}{'Platform'|__d:'platform_admin'}{/block}</h1>
                    </div>
                    <button type="button" class="btn btn-ghost btn-circle btn-sm" data-theme-toggle aria-label="{'Switch between the light and the dark theme'|__d:'platform_admin'}" title="{'Light / dark theme'|__d:'platform_admin'}">
                        <span class="dark-theme:hidden"><i class="fa-solid fa-moon"></i></span>
                        <span class="hidden dark-theme:inline"><i class="fa-solid fa-sun"></i></span>
                    </button>
                    {if $platform.partials.bell}{include file=$platform.partials.bell bell_size='btn-sm'}{/if}
                    {if $platform.user}
                        <div class="dropdown dropdown-end">
                            <button type="button" tabindex="0" class="btn btn-ghost btn-circle btn-sm" aria-label="{'Account'|__d:'platform_admin'}">
                                <span class="w-8 h-8 rounded-full bg-primary text-primary-content flex items-center justify-center text-xs font-bold">{$platform.user.initials|escape}</span>
                            </button>
                            <ul tabindex="0" class="dropdown-content menu bg-base-100 rounded-box z-40 w-64 p-2 shadow-xl border border-base-300 mt-2">
                                <li class="menu-title">
                                    <span class="text-base-content font-semibold">{$platform.user.name|escape}</span>
                                    <span class="text-xs font-normal text-base-content/60 truncate">{$platform.user.email|escape}</span>
                                </li>
                                {if $platform.tenant_home}
                                    <li><a href="{$platform.tenant_home.url|escape}"><i class="fa-solid {$platform.tenant_home.icon|escape} w-4"></i> {$platform.tenant_home.label|escape}</a></li>
                                {/if}
                                <li class="border-t border-base-300 mt-1 pt-1"><a href="{$platform.logout|escape}" class="text-error"><i class="fa-solid fa-right-from-bracket w-4"></i> {'Log out'|__d:'platform_admin'}</a></li>
                            </ul>
                        </div>
                    {/if}
                </header>

                <main class="flex-1 w-full max-w-6xl mx-auto p-4 lg:p-8 {if $platform.dock}pb-[calc(5.5rem+env(safe-area-inset-bottom,0px))] lg:pb-8{/if}">
                    {block name='content'}{/block}
                </main>
            </div>

            <div class="drawer-side z-30">
                <label for="platform-drawer" class="drawer-overlay" aria-label="{'Close the menu'|__d:'platform_admin'}"></label>
                <aside class="w-72 lg:w-64 min-h-full bg-base-100 border-r border-base-300 flex flex-col">
                    <div class="flex items-center gap-2 px-5 py-4">
                        <a href="{$platform.home|escape}" class="shrink-0">{include file=$platform.partials.brand class='text-2xl'}</a>
                        <span class="badge badge-neutral badge-sm">{'Platform'|__d:'platform_admin'}</span>
                    </div>
                    <ul class="menu w-full gap-0.5 p-3">
                        {foreach $platform.sections as $section}
                            {if $section.title}<li class="menu-title text-[11px] uppercase tracking-wider {if !$section@first}mt-3{/if}">{$section.title|escape}</li>{/if}
                            {foreach $section.items as $item}
                                <li>
                                    <a href="{$item.url|escape}" class="{if $item.active}bg-primary/12 text-primary font-semibold{/if}"{if $item.active} aria-current="page"{/if}{if $item.external} target="_blank" rel="noopener"{/if}>
                                        <i class="fa-solid {$item.icon|escape} w-4"></i> {$item.label|escape}
                                        {if $item.badge}<span class="badge badge-{$item.badge_tone|escape} badge-sm ml-auto">{$item.badge}</span>{/if}
                                        {if $item.external}<i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-base-content/40 ml-auto"></i>{/if}
                                    </a>
                                </li>
                            {/foreach}
                        {/foreach}
                    </ul>
                    {if $platform.tenant_home}
                        <ul class="menu w-full gap-0.5 px-3 pb-3 mt-auto">
                            <li><a href="{$platform.tenant_home.url|escape}" class="text-primary"><i class="fa-solid {$platform.tenant_home.icon|escape} w-4"></i> {$platform.tenant_home.label|escape}</a></li>
                        </ul>
                    {/if}
                </aside>
            </div>
        </div>

        {if $platform.dock}
            {* Phone: the main sections at the thumb; "More" opens the menu with the rest. *}
            <nav class="dock dock-sm h-[calc(3.75rem+env(safe-area-inset-bottom,0px))] pb-[env(safe-area-inset-bottom,0px)] bg-base-100/95 backdrop-blur-md border-t border-base-300 z-20 lg:hidden" aria-label="{'Main navigation'|__d:'platform_admin'}">
                {foreach $platform.dock as $item}
                    <a href="{$item.url|escape}" class="{if $item.active}dock-active text-primary{/if}"{if $item.active} aria-current="page"{/if}>
                        <span class="indicator">
                            <i class="fa-solid {$item.icon|escape}"></i>
                            {if $item.badge}<span class="indicator-item badge badge-{$item.badge_tone|escape} badge-xs">{$item.badge}</span>{/if}
                        </span>
                        <span class="dock-label">{$item.dock|escape}</span>
                    </a>
                {/foreach}
                <label for="platform-drawer" class="cursor-pointer {if $platform.more_active}dock-active text-primary{/if}">
                    <i class="fa-solid fa-ellipsis"></i><span class="dock-label">{'More'|__d:'platform_admin'}</span>
                </label>
            </nav>
        {/if}

        {include file='PlatformAdmin/_confirm_modal.tpl'}

        {include file=$platform.partials.scripts}
        {block name='script'}{/block}
    </body>
</html>
