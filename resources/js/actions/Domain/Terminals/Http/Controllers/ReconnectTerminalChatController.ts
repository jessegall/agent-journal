import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ReconnectTerminalChatController::__invoke
* @route '/terminal/chats/{chat}/reconnect'
*/
const ReconnectTerminalChatController = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReconnectTerminalChatController.url(args, options),
    method: 'post',
})

ReconnectTerminalChatController.definition = {
    methods: ["post"],
    url: '/terminal/chats/{chat}/reconnect',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\ReconnectTerminalChatController::__invoke
* @route '/terminal/chats/{chat}/reconnect'
*/
ReconnectTerminalChatController.url = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ReconnectTerminalChatController.definition.url
            .replace('{chat}', parsedArgs.chat.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ReconnectTerminalChatController::__invoke
* @route '/terminal/chats/{chat}/reconnect'
*/
ReconnectTerminalChatController.post = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReconnectTerminalChatController.url(args, options),
    method: 'post',
})

export default ReconnectTerminalChatController