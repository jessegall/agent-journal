import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\UnarchiveChatController::__invoke
* @route '/chats/{inbox}/unarchive'
*/
const UnarchiveChatController = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UnarchiveChatController.url(args, options),
    method: 'post',
})

UnarchiveChatController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/unarchive',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\UnarchiveChatController::__invoke
* @route '/chats/{inbox}/unarchive'
*/
UnarchiveChatController.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return UnarchiveChatController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\UnarchiveChatController::__invoke
* @route '/chats/{inbox}/unarchive'
*/
UnarchiveChatController.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UnarchiveChatController.url(args, options),
    method: 'post',
})

export default UnarchiveChatController