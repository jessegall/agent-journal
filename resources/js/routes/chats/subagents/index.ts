import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults, validateParameters } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}'
*/
export const show = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/subagents/{record}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}'
*/
show.url = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
            record: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
        record: args.record,
    }

    return show.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{record}', parsedArgs.record.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}'
*/
show.get = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}'
*/
show.head = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/overview'
*/
export const overview = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: overview.url(args, options),
    method: 'get',
})

overview.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/subagents/{record}/overview',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/overview'
*/
overview.url = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
            record: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
        record: args.record,
    }

    return overview.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{record}', parsedArgs.record.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/overview'
*/
overview.get = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: overview.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/overview'
*/
overview.head = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: overview.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/chat/{at?}'
*/
export const chat = (args: { inbox: string | number, record: string | number, at?: string | number } | [inbox: string | number, record: string | number, at: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: chat.url(args, options),
    method: 'get',
})

chat.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/subagents/{record}/chat/{at?}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/chat/{at?}'
*/
chat.url = (args: { inbox: string | number, record: string | number, at?: string | number } | [inbox: string | number, record: string | number, at: string | number ], options?: RouteQueryOptions) => {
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

    return chat.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{record}', parsedArgs.record.toString())
            .replace('{at?}', parsedArgs.at?.toString() ?? '')
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/chat/{at?}'
*/
chat.get = (args: { inbox: string | number, record: string | number, at?: string | number } | [inbox: string | number, record: string | number, at: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: chat.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/chat/{at?}'
*/
chat.head = (args: { inbox: string | number, record: string | number, at?: string | number } | [inbox: string | number, record: string | number, at: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: chat.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/activity'
*/
export const activity = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: activity.url(args, options),
    method: 'get',
})

activity.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/subagents/{record}/activity',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/activity'
*/
activity.url = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
            record: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
        record: args.record,
    }

    return activity.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{record}', parsedArgs.record.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/activity'
*/
activity.get = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: activity.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/activity'
*/
activity.head = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: activity.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/files'
*/
export const files = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: files.url(args, options),
    method: 'get',
})

files.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/subagents/{record}/files',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/files'
*/
files.url = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
            record: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
        record: args.record,
    }

    return files.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{record}', parsedArgs.record.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/files'
*/
files.get = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: files.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/files'
*/
files.head = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: files.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/terminal'
*/
export const terminal = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: terminal.url(args, options),
    method: 'get',
})

terminal.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/subagents/{record}/terminal',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/terminal'
*/
terminal.url = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
            record: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
        record: args.record,
    }

    return terminal.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{record}', parsedArgs.record.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/terminal'
*/
terminal.get = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: terminal.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/subagents/{record}/terminal'
*/
terminal.head = (args: { inbox: string | number, record: string | number } | [inbox: string | number, record: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: terminal.url(args, options),
    method: 'head',
})

