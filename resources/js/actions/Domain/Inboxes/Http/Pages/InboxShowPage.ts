import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Inboxes\Http\Pages\InboxShowPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxShowPage.php:30
* @route '/inboxes/{inbox}'
*/
const InboxShowPage = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: InboxShowPage.url(args, options),
    method: 'get',
})

InboxShowPage.definition = {
    methods: ["get","head"],
    url: '/inboxes/{inbox}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Inboxes\Http\Pages\InboxShowPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxShowPage.php:30
* @route '/inboxes/{inbox}'
*/
InboxShowPage.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return InboxShowPage.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Inboxes\Http\Pages\InboxShowPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxShowPage.php:30
* @route '/inboxes/{inbox}'
*/
InboxShowPage.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: InboxShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Inboxes\Http\Pages\InboxShowPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxShowPage.php:30
* @route '/inboxes/{inbox}'
*/
InboxShowPage.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: InboxShowPage.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Inboxes\Http\Pages\InboxShowPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxShowPage.php:30
* @route '/inboxes/{inbox}'
*/
const InboxShowPageForm = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: InboxShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Inboxes\Http\Pages\InboxShowPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxShowPage.php:30
* @route '/inboxes/{inbox}'
*/
InboxShowPageForm.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: InboxShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Inboxes\Http\Pages\InboxShowPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxShowPage.php:30
* @route '/inboxes/{inbox}'
*/
InboxShowPageForm.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: InboxShowPage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

InboxShowPage.form = InboxShowPageForm

export default InboxShowPage