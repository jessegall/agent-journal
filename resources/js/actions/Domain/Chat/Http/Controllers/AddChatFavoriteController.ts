import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\AddChatFavoriteController::__invoke
* @route '/chats/{inbox}/favorite'
*/
const AddChatFavoriteController = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AddChatFavoriteController.url(args, options),
    method: 'post',
})

AddChatFavoriteController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/favorite',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\AddChatFavoriteController::__invoke
* @route '/chats/{inbox}/favorite'
*/
AddChatFavoriteController.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return AddChatFavoriteController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\AddChatFavoriteController::__invoke
* @route '/chats/{inbox}/favorite'
*/
AddChatFavoriteController.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AddChatFavoriteController.url(args, options),
    method: 'post',
})

export default AddChatFavoriteController