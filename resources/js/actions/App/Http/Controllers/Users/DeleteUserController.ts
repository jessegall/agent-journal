import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Users\DeleteUserController::__invoke
* @route '/settings/users/{user}/delete'
*/
const DeleteUserController = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteUserController.url(args, options),
    method: 'post',
})

DeleteUserController.definition = {
    methods: ["post"],
    url: '/settings/users/{user}/delete',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Users\DeleteUserController::__invoke
* @route '/settings/users/{user}/delete'
*/
DeleteUserController.url = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { user: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { user: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            user: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        user: typeof args.user === 'object'
        ? args.user.id
        : args.user,
    }

    return DeleteUserController.definition.url
            .replace('{user}', parsedArgs.user.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Users\DeleteUserController::__invoke
* @route '/settings/users/{user}/delete'
*/
DeleteUserController.post = (args: { user: string | { id: string } } | [user: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteUserController.url(args, options),
    method: 'post',
})

export default DeleteUserController