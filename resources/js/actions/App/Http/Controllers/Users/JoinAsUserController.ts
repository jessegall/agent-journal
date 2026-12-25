import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Users\JoinAsUserController::__invoke
* @route '/join/{user}'
*/
const JoinAsUserController = (args: { user: string | number | { id: string | number } } | [user: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: JoinAsUserController.url(args, options),
    method: 'post',
})

JoinAsUserController.definition = {
    methods: ["post"],
    url: '/join/{user}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Users\JoinAsUserController::__invoke
* @route '/join/{user}'
*/
JoinAsUserController.url = (args: { user: string | number | { id: string | number } } | [user: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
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

    return JoinAsUserController.definition.url
            .replace('{user}', parsedArgs.user.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Users\JoinAsUserController::__invoke
* @route '/join/{user}'
*/
JoinAsUserController.post = (args: { user: string | number | { id: string | number } } | [user: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: JoinAsUserController.url(args, options),
    method: 'post',
})

export default JoinAsUserController