import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\RequestTerminalChatContinuationController::__invoke
* @route '/terminal/chats/{chat}/continue'
*/
export const continueMethod = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: continueMethod.url(args, options),
    method: 'post',
})

continueMethod.definition = {
    methods: ["post"],
    url: '/terminal/chats/{chat}/continue',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\RequestTerminalChatContinuationController::__invoke
* @route '/terminal/chats/{chat}/continue'
*/
continueMethod.url = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return continueMethod.definition.url
            .replace('{chat}', parsedArgs.chat.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\RequestTerminalChatContinuationController::__invoke
* @route '/terminal/chats/{chat}/continue'
*/
continueMethod.post = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: continueMethod.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\ReconnectTerminalChatController::__invoke
* @route '/terminal/chats/{chat}/reconnect'
*/
export const reconnect = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reconnect.url(args, options),
    method: 'post',
})

reconnect.definition = {
    methods: ["post"],
    url: '/terminal/chats/{chat}/reconnect',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\ReconnectTerminalChatController::__invoke
* @route '/terminal/chats/{chat}/reconnect'
*/
reconnect.url = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return reconnect.definition.url
            .replace('{chat}', parsedArgs.chat.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ReconnectTerminalChatController::__invoke
* @route '/terminal/chats/{chat}/reconnect'
*/
reconnect.post = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reconnect.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\WithdrawTerminalChatContinuationController::__invoke
* @route '/terminal/chats/{chat}/withdraw'
*/
export const withdraw = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: withdraw.url(args, options),
    method: 'post',
})

withdraw.definition = {
    methods: ["post"],
    url: '/terminal/chats/{chat}/withdraw',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\WithdrawTerminalChatContinuationController::__invoke
* @route '/terminal/chats/{chat}/withdraw'
*/
withdraw.url = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return withdraw.definition.url
            .replace('{chat}', parsedArgs.chat.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\WithdrawTerminalChatContinuationController::__invoke
* @route '/terminal/chats/{chat}/withdraw'
*/
withdraw.post = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: withdraw.url(args, options),
    method: 'post',
})

const chats = {
    continue: Object.assign(continueMethod, continueMethod),
    reconnect: Object.assign(reconnect, reconnect),
    withdraw: Object.assign(withdraw, withdraw),
}

export default chats