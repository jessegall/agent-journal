import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Accounts\ShareAccountController::__invoke
* @route '/actions/ShareAccountCommand/{target}'
*/
const ShareAccountController = (args: { target: string | number | { id: string | number } } | [target: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShareAccountController.url(args, options),
    method: 'post',
})

ShareAccountController.definition = {
    methods: ["post"],
    url: '/actions/ShareAccountCommand/{target}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Accounts\ShareAccountController::__invoke
* @route '/actions/ShareAccountCommand/{target}'
*/
ShareAccountController.url = (args: { target: string | number | { id: string | number } } | [target: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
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

    return ShareAccountController.definition.url
            .replace('{target}', parsedArgs.target.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Accounts\ShareAccountController::__invoke
* @route '/actions/ShareAccountCommand/{target}'
*/
ShareAccountController.post = (args: { target: string | number | { id: string | number } } | [target: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShareAccountController.url(args, options),
    method: 'post',
})

export default ShareAccountController