{* Previous / next of a paginated list. Expects $url (the list's path), $page and $pages; optional $param (the page's query parameter, 'pagina' by default), $query (the
   filters, already as "&name=value…") and $target (the id of the results for HTMX, e.g. '#event-results',
   swapped with outerHTML and pushed to the URL). Nothing with one page. *}
{if $pages > 1}
    {assign var='pagination_query' value=$query|default:''}
    {assign var='pagination_target' value=$target|default:''}
    {assign var='pagination_previous' value=$page - 1}
    {assign var='pagination_next' value=$page + 1}
    {assign var='pagination_param' value=$param|default:'pagina'}
    <nav class="join self-center" aria-label="{'Pages'|__d:'platform_admin'}">
        {if $page > 1}
            {assign var='pagination_href' value=$url|cat:'?'|cat:$pagination_param|cat:'='|cat:$pagination_previous|cat:$pagination_query}
            <a href="{$pagination_href|escape}" class="join-item btn btn-sm"{if $pagination_target} hx-get="{$pagination_href|escape}" hx-target="{$pagination_target|escape}" hx-swap="outerHTML" hx-push-url="true"{/if} aria-label="{'Previous page'|__d:'platform_admin'}"><i class="fa-solid fa-chevron-left"></i></a>
        {/if}
        <span class="join-item btn btn-sm btn-disabled tabular-nums">{$page} / {$pages}</span>
        {if $page < $pages}
            {assign var='pagination_href' value=$url|cat:'?'|cat:$pagination_param|cat:'='|cat:$pagination_next|cat:$pagination_query}
            <a href="{$pagination_href|escape}" class="join-item btn btn-sm"{if $pagination_target} hx-get="{$pagination_href|escape}" hx-target="{$pagination_target|escape}" hx-swap="outerHTML" hx-push-url="true"{/if} aria-label="{'Next page'|__d:'platform_admin'}"><i class="fa-solid fa-chevron-right"></i></a>
        {/if}
    </nav>
{/if}
