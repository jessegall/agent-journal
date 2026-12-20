import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/built-in/{piece}/details'
*/
export const details = (args: { piece: string | number } | [piece: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: details.url(args, options),
    method: 'get',
})

details.definition = {
    methods: ["get","head"],
    url: '/instructions/built-in/{piece}/details',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/built-in/{piece}/details'
*/
details.url = (args: { piece: string | number } | [piece: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { piece: args }
    }

    if (Array.isArray(args)) {
        args = {
            piece: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        piece: args.piece,
    }

    return details.definition.url
            .replace('{piece}', parsedArgs.piece.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/built-in/{piece}/details'
*/
details.get = (args: { piece: string | number } | [piece: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: details.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/built-in/{piece}/details'
*/
details.head = (args: { piece: string | number } | [piece: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: details.url(args, options),
    method: 'head',
})

const builtIn = {
    details: Object.assign(details, details),
}

export default builtIn