import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ChooseChatGithubAccountController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/use-github'
*/
export const use = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: use.url(args, options),
    method: 'post',
})

use.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/integrations/{integration}/use-github',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ChooseChatGithubAccountController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/use-github'
*/
use.url = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions) => {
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

    return use.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ChooseChatGithubAccountController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/use-github'
*/
use.post = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: use.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\StopUsingChatGithubAccountController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/leave-github'
*/
export const leave = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: leave.url(args, options),
    method: 'post',
})

leave.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/integrations/{integration}/leave-github',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\StopUsingChatGithubAccountController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/leave-github'
*/
leave.url = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions) => {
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

    return leave.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\StopUsingChatGithubAccountController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/leave-github'
*/
leave.post = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: leave.url(args, options),
    method: 'post',
})

