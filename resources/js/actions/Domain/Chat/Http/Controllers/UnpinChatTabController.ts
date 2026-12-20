import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\UnpinChatTabController::__invoke
* @route '/chats/{inbox}/unpin'
*/
const UnpinChatTabController = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UnpinChatTabController.url(args, options),
    method: 'post',
})

UnpinChatTabController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/unpin',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\UnpinChatTabController::__invoke
* @route '/chats/{inbox}/unpin'
*/
UnpinChatTabController.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return UnpinChatTabController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\UnpinChatTabController::__invoke
* @route '/chats/{inbox}/unpin'
*/
UnpinChatTabController.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UnpinChatTabController.url(args, options),
    method: 'post',
})

export default UnpinChatTabController