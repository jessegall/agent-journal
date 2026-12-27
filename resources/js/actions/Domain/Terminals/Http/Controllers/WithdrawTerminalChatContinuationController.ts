import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\WithdrawTerminalChatContinuationController::__invoke
* @route '/terminal/chats/{chat}/withdraw'
*/
const WithdrawTerminalChatContinuationController = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: WithdrawTerminalChatContinuationController.url(args, options),
    method: 'post',
})

WithdrawTerminalChatContinuationController.definition = {
    methods: ["post"],
    url: '/terminal/chats/{chat}/withdraw',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\WithdrawTerminalChatContinuationController::__invoke
* @route '/terminal/chats/{chat}/withdraw'
*/
WithdrawTerminalChatContinuationController.url = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return WithdrawTerminalChatContinuationController.definition.url
            .replace('{chat}', parsedArgs.chat.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\WithdrawTerminalChatContinuationController::__invoke
* @route '/terminal/chats/{chat}/withdraw'
*/
WithdrawTerminalChatContinuationController.post = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: WithdrawTerminalChatContinuationController.url(args, options),
    method: 'post',
})

export default WithdrawTerminalChatContinuationController