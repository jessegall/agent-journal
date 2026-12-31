import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\CloseChatTabsController::__invoke
* @route '/chats/{inbox}/close-tabs/{side}'
*/
const CloseChatTabsController = (args: { inbox: string | number, side: string | number } | [inbox: string | number, side: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CloseChatTabsController.url(args, options),
    method: 'post',
})

CloseChatTabsController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/close-tabs/{side}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\CloseChatTabsController::__invoke
* @route '/chats/{inbox}/close-tabs/{side}'
*/
CloseChatTabsController.url = (args: { inbox: string | number, side: string | number } | [inbox: string | number, side: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
            side: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
        side: args.side,
    }

    return CloseChatTabsController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{side}', parsedArgs.side.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\CloseChatTabsController::__invoke
* @route '/chats/{inbox}/close-tabs/{side}'
*/
CloseChatTabsController.post = (args: { inbox: string | number, side: string | number } | [inbox: string | number, side: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CloseChatTabsController.url(args, options),
    method: 'post',
})

export default CloseChatTabsController