import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\AllowAllActionsInChatController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/allow-all'
*/
const AllowAllActionsInChatController = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AllowAllActionsInChatController.url(args, options),
    method: 'post',
})

AllowAllActionsInChatController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/integrations/{integration}/allow-all',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\AllowAllActionsInChatController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/allow-all'
*/
AllowAllActionsInChatController.url = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions) => {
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

    return AllowAllActionsInChatController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\AllowAllActionsInChatController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/allow-all'
*/
AllowAllActionsInChatController.post = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AllowAllActionsInChatController.url(args, options),
    method: 'post',
})

export default AllowAllActionsInChatController