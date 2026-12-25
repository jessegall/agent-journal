import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/help/tools/{tool}'
*/
export const show = (args: { tool: string | number } | [tool: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/help/tools/{tool}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/help/tools/{tool}'
*/
show.url = (args: { tool: string | number } | [tool: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { tool: args }
    }

    if (Array.isArray(args)) {
        args = {
            tool: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        tool: args.tool,
    }

    return show.definition.url
            .replace('{tool}', parsedArgs.tool.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/help/tools/{tool}'
*/
show.get = (args: { tool: string | number } | [tool: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/help/tools/{tool}'
*/
show.head = (args: { tool: string | number } | [tool: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const tools = {
    show: Object.assign(show, show),
}

export default tools