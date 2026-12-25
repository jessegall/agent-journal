import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Accounts\DeleteAccountController::__invoke
* @route '/actions/DeleteAccountCommand/{target}'
*/
const DeleteAccountController = (args: { target: string | number | { id: string | number } } | [target: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteAccountController.url(args, options),
    method: 'post',
})

DeleteAccountController.definition = {
    methods: ["post"],
    url: '/actions/DeleteAccountCommand/{target}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Accounts\DeleteAccountController::__invoke
* @route '/actions/DeleteAccountCommand/{target}'
*/
DeleteAccountController.url = (args: { target: string | number | { id: string | number } } | [target: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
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

    return DeleteAccountController.definition.url
            .replace('{target}', parsedArgs.target.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Accounts\DeleteAccountController::__invoke
* @route '/actions/DeleteAccountCommand/{target}'
*/
DeleteAccountController.post = (args: { target: string | number | { id: string | number } } | [target: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteAccountController.url(args, options),
    method: 'post',
})

export default DeleteAccountController