import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\StopUsingChatGithubAccountController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/leave-github'
*/
const StopUsingChatGithubAccountController = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StopUsingChatGithubAccountController.url(args, options),
    method: 'post',
})

StopUsingChatGithubAccountController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/integrations/{integration}/leave-github',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\StopUsingChatGithubAccountController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/leave-github'
*/
StopUsingChatGithubAccountController.url = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions) => {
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

    return StopUsingChatGithubAccountController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\StopUsingChatGithubAccountController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/leave-github'
*/
StopUsingChatGithubAccountController.post = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StopUsingChatGithubAccountController.url(args, options),
    method: 'post',
})

export default StopUsingChatGithubAccountController