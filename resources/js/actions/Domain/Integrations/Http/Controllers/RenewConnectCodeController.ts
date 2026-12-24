import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\RenewConnectCodeController::__invoke
* @route '/actions/RenewConnectCodeCommand/{target}'
*/
const RenewConnectCodeController = (args: { target: string | number | { id: string | number } } | [target: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RenewConnectCodeController.url(args, options),
    method: 'post',
})

RenewConnectCodeController.definition = {
    methods: ["post"],
    url: '/actions/RenewConnectCodeCommand/{target}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\RenewConnectCodeController::__invoke
* @route '/actions/RenewConnectCodeCommand/{target}'
*/
RenewConnectCodeController.url = (args: { target: string | number | { id: string | number } } | [target: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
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

    return RenewConnectCodeController.definition.url
            .replace('{target}', parsedArgs.target.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\RenewConnectCodeController::__invoke
* @route '/actions/RenewConnectCodeCommand/{target}'
*/
RenewConnectCodeController.post = (args: { target: string | number | { id: string | number } } | [target: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RenewConnectCodeController.url(args, options),
    method: 'post',
})

export default RenewConnectCodeController