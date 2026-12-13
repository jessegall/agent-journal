import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Responses\NotFoundResponder::__invoke
* @see app/Http/Responses/NotFoundResponder.php:33
* @route '/{fallbackPlaceholder}'
*/
const NotFoundResponder = (args: { fallbackPlaceholder: string | number } | [fallbackPlaceholder: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: NotFoundResponder.url(args, options),
    method: 'get',
})

NotFoundResponder.definition = {
    methods: ["get","head"],
    url: '/{fallbackPlaceholder}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Responses\NotFoundResponder::__invoke
* @see app/Http/Responses/NotFoundResponder.php:33
* @route '/{fallbackPlaceholder}'
*/
NotFoundResponder.url = (args: { fallbackPlaceholder: string | number } | [fallbackPlaceholder: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return NotFoundResponder.definition.url
            .replace('{fallbackPlaceholder}', parsedArgs.fallbackPlaceholder.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Responses\NotFoundResponder::__invoke
* @see app/Http/Responses/NotFoundResponder.php:33
* @route '/{fallbackPlaceholder}'
*/
NotFoundResponder.get = (args: { fallbackPlaceholder: string | number } | [fallbackPlaceholder: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: NotFoundResponder.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Responses\NotFoundResponder::__invoke
* @see app/Http/Responses/NotFoundResponder.php:33
* @route '/{fallbackPlaceholder}'
*/
NotFoundResponder.head = (args: { fallbackPlaceholder: string | number } | [fallbackPlaceholder: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: NotFoundResponder.url(args, options),
    method: 'head',
})

export default NotFoundResponder