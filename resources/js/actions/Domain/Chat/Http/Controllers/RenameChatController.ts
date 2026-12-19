import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\RenameChatController::__invoke
* @route '/chats/{inbox}/rename'
*/
const RenameChatController = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RenameChatController.url(args, options),
    method: 'post',
})

RenameChatController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/rename',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\RenameChatController::__invoke
* @route '/chats/{inbox}/rename'
*/
RenameChatController.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RenameChatController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\RenameChatController::__invoke
* @route '/chats/{inbox}/rename'
*/
RenameChatController.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RenameChatController.url(args, options),
    method: 'post',
})

export default RenameChatController