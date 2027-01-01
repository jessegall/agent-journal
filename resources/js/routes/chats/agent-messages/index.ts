import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults, validateParameters } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/agent-messages/{record}/{at?}'
*/
export const show = (args: { inbox: string | number, record: string | number, at?: string | number } | [inbox: string | number, record: string | number, at: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/agent-messages/{record}/{at?}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/agent-messages/{record}/{at?}'
*/
show.url = (args: { inbox: string | number, record: string | number, at?: string | number } | [inbox: string | number, record: string | number, at: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
            record: args[1],
            at: args[2],
        }
    }

    args = applyUrlDefaults(args)

    validateParameters(args, [
        "at",
    ])

    const parsedArgs = {
        inbox: args.inbox,
        record: args.record,
        at: args.at,
    }

    return show.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{record}', parsedArgs.record.toString())
            .replace('{at?}', parsedArgs.at?.toString() ?? '')
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/agent-messages/{record}/{at?}'
*/
show.get = (args: { inbox: string | number, record: string | number, at?: string | number } | [inbox: string | number, record: string | number, at: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/agent-messages/{record}/{at?}'
*/
show.head = (args: { inbox: string | number, record: string | number, at?: string | number } | [inbox: string | number, record: string | number, at: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const agentMessages = {
    show: Object.assign(show, show),
}

export default agentMessages