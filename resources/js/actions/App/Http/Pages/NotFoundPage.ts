import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Pages\NotFoundPage::__invoke
* @see app/Http/Pages/NotFoundPage.php:32
* @route '/{fallbackPlaceholder}'
*/
const NotFoundPage = (args: { fallbackPlaceholder: string | number } | [fallbackPlaceholder: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: NotFoundPage.url(args, options),
    method: 'get',
})

NotFoundPage.definition = {
    methods: ["get","head"],
    url: '/{fallbackPlaceholder}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Pages\NotFoundPage::__invoke
* @see app/Http/Pages/NotFoundPage.php:32
* @route '/{fallbackPlaceholder}'
*/
NotFoundPage.url = (args: { fallbackPlaceholder: string | number } | [fallbackPlaceholder: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { fallbackPlaceholder: args }
    }

    if (Array.isArray(args)) {
        args = {
            fallbackPlaceholder: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        fallbackPlaceholder: args.fallbackPlaceholder,
    }

    return NotFoundPage.definition.url
            .replace('{fallbackPlaceholder}', parsedArgs.fallbackPlaceholder.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Pages\NotFoundPage::__invoke
* @see app/Http/Pages/NotFoundPage.php:32
* @route '/{fallbackPlaceholder}'
*/
NotFoundPage.get = (args: { fallbackPlaceholder: string | number } | [fallbackPlaceholder: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: NotFoundPage.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Pages\NotFoundPage::__invoke
* @see app/Http/Pages/NotFoundPage.php:32
* @route '/{fallbackPlaceholder}'
*/
NotFoundPage.head = (args: { fallbackPlaceholder: string | number } | [fallbackPlaceholder: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: NotFoundPage.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Pages\NotFoundPage::__invoke
* @see app/Http/Pages/NotFoundPage.php:32
* @route '/{fallbackPlaceholder}'
*/
const NotFoundPageForm = (args: { fallbackPlaceholder: string | number } | [fallbackPlaceholder: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: NotFoundPage.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Pages\NotFoundPage::__invoke
* @see app/Http/Pages/NotFoundPage.php:32
* @route '/{fallbackPlaceholder}'
*/
NotFoundPageForm.get = (args: { fallbackPlaceholder: string | number } | [fallbackPlaceholder: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: NotFoundPage.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Pages\NotFoundPage::__invoke
* @see app/Http/Pages/NotFoundPage.php:32
* @route '/{fallbackPlaceholder}'
*/
NotFoundPageForm.head = (args: { fallbackPlaceholder: string | number } | [fallbackPlaceholder: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: NotFoundPage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

NotFoundPage.form = NotFoundPageForm

export default NotFoundPage