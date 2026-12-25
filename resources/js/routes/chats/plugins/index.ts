import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/plugins/{plugin}'
*/
export const show = (args: { inbox: string | number, plugin: string | number } | [inbox: string | number, plugin: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/plugins/{plugin}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/plugins/{plugin}'
*/
show.url = (args: { inbox: string | number, plugin: string | number } | [inbox: string | number, plugin: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
            plugin: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
        plugin: args.plugin,
    }

    return show.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/plugins/{plugin}'
*/
show.get = (args: { inbox: string | number, plugin: string | number } | [inbox: string | number, plugin: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/plugins/{plugin}'
*/
show.head = (args: { inbox: string | number, plugin: string | number } | [inbox: string | number, plugin: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const plugins = {
    show: Object.assign(show, show),
}

export default plugins