import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/health/{measure}'
*/
export const show = (args: { measure: string | number } | [measure: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/settings/health/{measure}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/health/{measure}'
*/
show.url = (args: { measure: string | number } | [measure: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { measure: args }
    }

    if (Array.isArray(args)) {
        args = {
            measure: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        measure: args.measure,
    }

    return show.definition.url
            .replace('{measure}', parsedArgs.measure.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/health/{measure}'
*/
show.get = (args: { measure: string | number } | [measure: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/health/{measure}'
*/
show.head = (args: { measure: string | number } | [measure: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const health = {
    show: Object.assign(show, show),
}

export default health