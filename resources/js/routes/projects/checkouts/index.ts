import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\SwitchProjectCheckoutController::__invoke
* @route '/projects/checkouts/{checkout}/switch'
*/
export const switchMethod = (args: { checkout: string | number } | [checkout: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: switchMethod.url(args, options),
    method: 'post',
})

switchMethod.definition = {
    methods: ["post"],
    url: '/projects/checkouts/{checkout}/switch',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\SwitchProjectCheckoutController::__invoke
* @route '/projects/checkouts/{checkout}/switch'
*/
switchMethod.url = (args: { checkout: string | number } | [checkout: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return switchMethod.definition.url
            .replace('{checkout}', parsedArgs.checkout.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\SwitchProjectCheckoutController::__invoke
* @route '/projects/checkouts/{checkout}/switch'
*/
switchMethod.post = (args: { checkout: string | number } | [checkout: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: switchMethod.url(args, options),
    method: 'post',
})

const checkouts = {
    switch: Object.assign(switchMethod, switchMethod),
}

export default checkouts