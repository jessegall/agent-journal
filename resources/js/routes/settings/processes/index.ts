import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/processes/{process}'
*/
export const show = (args: { process: string | number } | [process: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/settings/processes/{process}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/processes/{process}'
*/
show.url = (args: { process: string | number } | [process: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { process: args }
    }

    if (Array.isArray(args)) {
        args = {
            process: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        process: args.process,
    }

    return show.definition.url
            .replace('{process}', parsedArgs.process.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/processes/{process}'
*/
show.get = (args: { process: string | number } | [process: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/settings/processes/{process}'
*/
show.head = (args: { process: string | number } | [process: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const processes = {
    show: Object.assign(show, show),
}

export default processes