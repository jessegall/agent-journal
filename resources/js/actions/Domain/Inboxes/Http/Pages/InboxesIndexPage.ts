import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Inboxes\Http\Pages\InboxesIndexPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxesIndexPage.php:38
* @route '/inboxes'
*/
const InboxesIndexPage = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: InboxesIndexPage.url(options),
    method: 'get',
})

InboxesIndexPage.definition = {
    methods: ["get","head"],
    url: '/inboxes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Inboxes\Http\Pages\InboxesIndexPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxesIndexPage.php:38
* @route '/inboxes'
*/
InboxesIndexPage.url = (options?: RouteQueryOptions) => {
    return InboxesIndexPage.definition.url + queryParams(options)
}

/**
* @see \Domain\Inboxes\Http\Pages\InboxesIndexPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxesIndexPage.php:38
* @route '/inboxes'
*/
InboxesIndexPage.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: InboxesIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Inboxes\Http\Pages\InboxesIndexPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxesIndexPage.php:38
* @route '/inboxes'
*/
InboxesIndexPage.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: InboxesIndexPage.url(options),
    method: 'head',
})

/**
* @see \Domain\Inboxes\Http\Pages\InboxesIndexPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxesIndexPage.php:38
* @route '/inboxes'
*/
const InboxesIndexPageForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: InboxesIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Inboxes\Http\Pages\InboxesIndexPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxesIndexPage.php:38
* @route '/inboxes'
*/
InboxesIndexPageForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: InboxesIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Inboxes\Http\Pages\InboxesIndexPage::__invoke
* @see domain/Inboxes/src/Http/Pages/InboxesIndexPage.php:38
* @route '/inboxes'
*/
InboxesIndexPageForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: InboxesIndexPage.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

InboxesIndexPage.form = InboxesIndexPageForm

export default InboxesIndexPage