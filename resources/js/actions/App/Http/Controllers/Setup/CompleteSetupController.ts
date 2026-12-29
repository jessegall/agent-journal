import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\CompleteSetupController::__invoke
* @route '/setups/{setup}/done'
*/
const CompleteSetupController = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CompleteSetupController.url(args, options),
    method: 'get',
})

CompleteSetupController.definition = {
    methods: ["get","head"],
    url: '/setups/{setup}/done',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Setup\CompleteSetupController::__invoke
* @route '/setups/{setup}/done'
*/
CompleteSetupController.url = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { setup: args }
    }

    if (Array.isArray(args)) {
        args = {
            setup: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        setup: args.setup,
    }

    return CompleteSetupController.definition.url
            .replace('{setup}', parsedArgs.setup.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\CompleteSetupController::__invoke
* @route '/setups/{setup}/done'
*/
CompleteSetupController.get = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CompleteSetupController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setup\CompleteSetupController::__invoke
* @route '/setups/{setup}/done'
*/
CompleteSetupController.head = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: CompleteSetupController.url(args, options),
    method: 'head',
})

export default CompleteSetupController