import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\OpenChatMessageController::__invoke
* @route '/chats/{inbox}/messages/{message}'
*/
const OpenChatMessageController = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenChatMessageController.url(args, options),
    method: 'get',
})

OpenChatMessageController.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/messages/{message}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\OpenChatMessageController::__invoke
* @route '/chats/{inbox}/messages/{message}'
*/
OpenChatMessageController.url = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
            message: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
        message: args.message,
    }

    return OpenChatMessageController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{message}', parsedArgs.message.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\OpenChatMessageController::__invoke
* @route '/chats/{inbox}/messages/{message}'
*/
OpenChatMessageController.get = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenChatMessageController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\OpenChatMessageController::__invoke
* @route '/chats/{inbox}/messages/{message}'
*/
OpenChatMessageController.head = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: OpenChatMessageController.url(args, options),
    method: 'head',
})

export default OpenChatMessageController