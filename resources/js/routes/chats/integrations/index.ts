import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\AllowAllActionsInChatController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/allow-all'
*/
export const allow = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: allow.url(args, options),
    method: 'post',
})

allow.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/integrations/{integration}/allow-all',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\AllowAllActionsInChatController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/allow-all'
*/
allow.url = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions) => {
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

    return allow.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\AllowAllActionsInChatController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/allow-all'
*/
allow.post = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: allow.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\StopAllowingAllActionsInChatController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/ask-owner'
*/
export const stop = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: stop.url(args, options),
    method: 'post',
})

stop.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/integrations/{integration}/ask-owner',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\StopAllowingAllActionsInChatController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/ask-owner'
*/
stop.url = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions) => {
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

    return stop.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\StopAllowingAllActionsInChatController::__invoke
* @route '/chats/{inbox}/integrations/{integration}/ask-owner'
*/
stop.post = (args: { inbox: string | number, integration: string | number } | [inbox: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: stop.url(args, options),
    method: 'post',
})

const integrations = {
    allow: Object.assign(allow, allow),
    stop: Object.assign(stop, stop),
}

export default integrations