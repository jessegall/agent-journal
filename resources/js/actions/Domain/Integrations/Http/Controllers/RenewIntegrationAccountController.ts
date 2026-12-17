import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\RenewIntegrationAccountController::__invoke
* @route '/integrations/{integration}/approve'
*/
const RenewIntegrationAccountController = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RenewIntegrationAccountController.url(args, options),
    method: 'post',
})

RenewIntegrationAccountController.definition = {
    methods: ["post"],
    url: '/integrations/{integration}/approve',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\RenewIntegrationAccountController::__invoke
* @route '/integrations/{integration}/approve'
*/
RenewIntegrationAccountController.url = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { integration: args }
    }

    if (Array.isArray(args)) {
        args = {
            integration: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        integration: args.integration,
    }

    return RenewIntegrationAccountController.definition.url
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\RenewIntegrationAccountController::__invoke
* @route '/integrations/{integration}/approve'
*/
RenewIntegrationAccountController.post = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RenewIntegrationAccountController.url(args, options),
    method: 'post',
})

export default RenewIntegrationAccountController