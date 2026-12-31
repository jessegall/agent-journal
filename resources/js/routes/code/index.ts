import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults, validateParameters } from './../../wayfinder'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/{project}/code/{path?}'
*/
export const project = (args: { project: string | number, path?: string | number } | [project: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: project.url(args, options),
    method: 'get',
})

project.definition = {
    methods: ["get","head"],
    url: '/projects/{project}/code/{path?}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/{project}/code/{path?}'
*/
project.url = (args: { project: string | number, path?: string | number } | [project: string | number, path: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            project: args[0],
            path: args[1],
        }
    }

    args = applyUrlDefaults(args)

    validateParameters(args, [
        "path",
    ])

    const parsedArgs = {
        project: args.project,
        path: args.path,
    }

    return project.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace('{path?}', parsedArgs.path?.toString() ?? '')
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/{project}/code/{path?}'
*/
project.get = (args: { project: string | number, path?: string | number } | [project: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: project.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/{project}/code/{path?}'
*/
project.head = (args: { project: string | number, path?: string | number } | [project: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: project.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/code/{path?}'
*/
export const chat = (args: { inbox: string | number, path?: string | number } | [inbox: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: chat.url(args, options),
    method: 'get',
})

chat.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/code/{path?}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/code/{path?}'
*/
chat.url = (args: { inbox: string | number, path?: string | number } | [inbox: string | number, path: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
            path: args[1],
        }
    }

    args = applyUrlDefaults(args)

    validateParameters(args, [
        "path",
    ])

    const parsedArgs = {
        inbox: args.inbox,
        path: args.path,
    }

    return chat.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{path?}', parsedArgs.path?.toString() ?? '')
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/code/{path?}'
*/
chat.get = (args: { inbox: string | number, path?: string | number } | [inbox: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: chat.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/chats/{inbox}/code/{path?}'
*/
chat.head = (args: { inbox: string | number, path?: string | number } | [inbox: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: chat.url(args, options),
    method: 'head',
})

const code = {
    project: Object.assign(project, project),
    chat: Object.assign(chat, chat),
}

export default code