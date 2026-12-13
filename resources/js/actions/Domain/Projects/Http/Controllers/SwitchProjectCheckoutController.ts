import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\SwitchProjectCheckoutController::__invoke
* @route '/projects/checkouts/{checkout}/switch'
*/
const SwitchProjectCheckoutController = (args: { checkout: string | number } | [checkout: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SwitchProjectCheckoutController.url(args, options),
    method: 'post',
})

SwitchProjectCheckoutController.definition = {
    methods: ["post"],
    url: '/projects/checkouts/{checkout}/switch',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\SwitchProjectCheckoutController::__invoke
* @route '/projects/checkouts/{checkout}/switch'
*/
SwitchProjectCheckoutController.url = (args: { checkout: string | number } | [checkout: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { checkout: args }
    }

    if (Array.isArray(args)) {
        args = {
            checkout: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        checkout: args.checkout,
    }

    return SwitchProjectCheckoutController.definition.url
            .replace('{checkout}', parsedArgs.checkout.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\SwitchProjectCheckoutController::__invoke
* @route '/projects/checkouts/{checkout}/switch'
*/
SwitchProjectCheckoutController.post = (args: { checkout: string | number } | [checkout: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SwitchProjectCheckoutController.url(args, options),
    method: 'post',
})

export default SwitchProjectCheckoutController