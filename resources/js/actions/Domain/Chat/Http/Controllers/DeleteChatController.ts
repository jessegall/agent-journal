import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\DeleteChatController::__invoke
* @route '/chats/{inbox}/delete'
*/
const DeleteChatController = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteChatController.url(args, options),
    method: 'post',
})

DeleteChatController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/delete',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\DeleteChatController::__invoke
* @route '/chats/{inbox}/delete'
*/
DeleteChatController.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return DeleteChatController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\DeleteChatController::__invoke
* @route '/chats/{inbox}/delete'
*/
DeleteChatController.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteChatController.url(args, options),
    method: 'post',
})

export default DeleteChatController