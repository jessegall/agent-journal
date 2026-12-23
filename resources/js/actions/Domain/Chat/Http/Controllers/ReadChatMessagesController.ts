import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\ReadChatMessagesController::__invoke
* @route '/chats/{inbox}/read'
*/
const ReadChatMessagesController = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReadChatMessagesController.url(args, options),
    method: 'post',
})

ReadChatMessagesController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/read',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\ReadChatMessagesController::__invoke
* @route '/chats/{inbox}/read'
*/
ReadChatMessagesController.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return ReadChatMessagesController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ReadChatMessagesController::__invoke
* @route '/chats/{inbox}/read'
*/
ReadChatMessagesController.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReadChatMessagesController.url(args, options),
    method: 'post',
})

export default ReadChatMessagesController