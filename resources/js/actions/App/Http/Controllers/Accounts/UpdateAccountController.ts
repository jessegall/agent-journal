import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Accounts\UpdateAccountController::__invoke
* @route '/actions/UpdateAccountCommand/{target}'
*/
const UpdateAccountController = (args: { target: string | number | { id: string | number } } | [target: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateAccountController.url(args, options),
    method: 'post',
})

UpdateAccountController.definition = {
    methods: ["post"],
    url: '/actions/UpdateAccountCommand/{target}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Accounts\UpdateAccountController::__invoke
* @route '/actions/UpdateAccountCommand/{target}'
*/
UpdateAccountController.url = (args: { target: string | number | { id: string | number } } | [target: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { target: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { target: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            target: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        target: typeof args.target === 'object'
        ? args.target.id
        : args.target,
    }

    return UpdateAccountController.definition.url
            .replace('{target}', parsedArgs.target.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Accounts\UpdateAccountController::__invoke
* @route '/actions/UpdateAccountCommand/{target}'
*/
UpdateAccountController.post = (args: { target: string | number | { id: string | number } } | [target: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateAccountController.url(args, options),
    method: 'post',
})

export default UpdateAccountController