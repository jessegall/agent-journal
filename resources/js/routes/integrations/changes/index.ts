import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/changes/{change}'
*/
export const show = (args: { change: string | number } | [change: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/integrations/changes/{change}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/changes/{change}'
*/
show.url = (args: { change: string | number } | [change: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { change: args }
    }

    if (Array.isArray(args)) {
        args = {
            change: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        change: args.change,
    }

    return show.definition.url
            .replace('{change}', parsedArgs.change.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/changes/{change}'
*/
show.get = (args: { change: string | number } | [change: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/changes/{change}'
*/
show.head = (args: { change: string | number } | [change: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const changes = {
    show: Object.assign(show, show),
}

export default changes