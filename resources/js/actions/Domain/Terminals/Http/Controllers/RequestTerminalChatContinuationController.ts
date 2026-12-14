import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\RequestTerminalChatContinuationController::__invoke
* @route '/terminal/chats/{chat}/continue'
*/
const RequestTerminalChatContinuationController = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestTerminalChatContinuationController.url(args, options),
    method: 'post',
})

RequestTerminalChatContinuationController.definition = {
    methods: ["post"],
    url: '/terminal/chats/{chat}/continue',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\RequestTerminalChatContinuationController::__invoke
* @route '/terminal/chats/{chat}/continue'
*/
RequestTerminalChatContinuationController.url = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { chat: args }
    }

    if (Array.isArray(args)) {
        args = {
            chat: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        chat: args.chat,
    }

    return RequestTerminalChatContinuationController.definition.url
            .replace('{chat}', parsedArgs.chat.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\RequestTerminalChatContinuationController::__invoke
* @route '/terminal/chats/{chat}/continue'
*/
RequestTerminalChatContinuationController.post = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestTerminalChatContinuationController.url(args, options),
    method: 'post',
})

export default RequestTerminalChatContinuationController