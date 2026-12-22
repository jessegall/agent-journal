import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\StopAllowingAllActionsInChatController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/ask-owner'
*/
const StopAllowingAllActionsInChatController = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StopAllowingAllActionsInChatController.url(args, options),
    method: 'post',
})

StopAllowingAllActionsInChatController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/integrations/{integration}/ask-owner',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\StopAllowingAllActionsInChatController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/ask-owner'
*/
StopAllowingAllActionsInChatController.url = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
            integration: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
        integration: args.integration,
    }

    return StopAllowingAllActionsInChatController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\StopAllowingAllActionsInChatController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/ask-owner'
*/
StopAllowingAllActionsInChatController.post = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StopAllowingAllActionsInChatController.url(args, options),
    method: 'post',
})

export default StopAllowingAllActionsInChatController