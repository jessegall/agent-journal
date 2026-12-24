import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ChooseChatGithubAccountController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/use-github'
*/
const ChooseChatGithubAccountController = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseChatGithubAccountController.url(args, options),
    method: 'post',
})

ChooseChatGithubAccountController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/integrations/{integration}/use-github',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ChooseChatGithubAccountController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/use-github'
*/
ChooseChatGithubAccountController.url = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions) => {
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

    return ChooseChatGithubAccountController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ChooseChatGithubAccountController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/use-github'
*/
ChooseChatGithubAccountController.post = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseChatGithubAccountController.url(args, options),
    method: 'post',
})

export default ChooseChatGithubAccountController