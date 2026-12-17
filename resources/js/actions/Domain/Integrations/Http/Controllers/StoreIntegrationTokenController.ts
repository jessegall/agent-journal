import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults, validateParameters } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\StoreIntegrationTokenController::__invoke
* @route '/integrations/connect/{provider}/{integration?}'
*/
const StoreIntegrationTokenController = (args: { provider: string | number, integration?: string | number } | [provider: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StoreIntegrationTokenController.url(args, options),
    method: 'post',
})

StoreIntegrationTokenController.definition = {
    methods: ["post"],
    url: '/integrations/connect/{provider}/{integration?}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\StoreIntegrationTokenController::__invoke
* @route '/integrations/connect/{provider}/{integration?}'
*/
StoreIntegrationTokenController.url = (args: { provider: string | number, integration?: string | number } | [provider: string | number, integration: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            provider: args[0],
            integration: args[1],
        }
    }

    args = applyUrlDefaults(args)

    validateParameters(args, [
        "integration",
    ])

    const parsedArgs = {
        provider: args.provider,
        integration: args.integration,
    }

    return StoreIntegrationTokenController.definition.url
            .replace('{provider}', parsedArgs.provider.toString())
            .replace('{integration?}', parsedArgs.integration?.toString() ?? '')
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\StoreIntegrationTokenController::__invoke
* @route '/integrations/connect/{provider}/{integration?}'
*/
StoreIntegrationTokenController.post = (args: { provider: string | number, integration?: string | number } | [provider: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StoreIntegrationTokenController.url(args, options),
    method: 'post',
})

export default StoreIntegrationTokenController