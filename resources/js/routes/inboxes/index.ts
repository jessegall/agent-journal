import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Inboxes\Http\Pages\InboxesIndexPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxesIndexPage.php:30
* @route '/inboxes'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/inboxes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Inboxes\Http\Pages\InboxesIndexPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxesIndexPage.php:30
* @route '/inboxes'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Inboxes\Http\Pages\InboxesIndexPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxesIndexPage.php:30
* @route '/inboxes'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Inboxes\Http\Pages\InboxesIndexPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxesIndexPage.php:30
* @route '/inboxes'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Inboxes\Http\Pages\InboxesIndexPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxesIndexPage.php:30
* @route '/inboxes'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Inboxes\Http\Pages\InboxesIndexPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxesIndexPage.php:30
* @route '/inboxes'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Inboxes\Http\Pages\InboxesIndexPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxesIndexPage.php:30
* @route '/inboxes'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \Domain\Inboxes\Http\Pages\InboxShowPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxShowPage.php:30
* @route '/inboxes/{inbox}'
*/
export const show = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/inboxes/{inbox}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Inboxes\Http\Pages\InboxShowPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxShowPage.php:30
* @route '/inboxes/{inbox}'
*/
show.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return show.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Inboxes\Http\Pages\InboxShowPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxShowPage.php:30
* @route '/inboxes/{inbox}'
*/
show.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Inboxes\Http\Pages\InboxShowPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxShowPage.php:30
* @route '/inboxes/{inbox}'
*/
show.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Inboxes\Http\Pages\InboxShowPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxShowPage.php:30
* @route '/inboxes/{inbox}'
*/
const showForm = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Inboxes\Http\Pages\InboxShowPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxShowPage.php:30
* @route '/inboxes/{inbox}'
*/
showForm.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Inboxes\Http\Pages\InboxShowPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxShowPage.php:30
* @route '/inboxes/{inbox}'
*/
showForm.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

const inboxes = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
}

export default inboxes