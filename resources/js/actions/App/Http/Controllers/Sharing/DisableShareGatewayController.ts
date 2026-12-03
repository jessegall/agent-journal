import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Sharing\DisableShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/DisableShareGatewayController.php:21
* @route '/sharing/gateways/{configuration}'
*/
const DisableShareGatewayController = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: DisableShareGatewayController.url(args, options),
    method: 'delete',
})

DisableShareGatewayController.definition = {
    methods: ["delete"],
    url: '/sharing/gateways/{configuration}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Sharing\DisableShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/DisableShareGatewayController.php:21
* @route '/sharing/gateways/{configuration}'
*/
DisableShareGatewayController.url = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { configuration: args }
    }

    if (Array.isArray(args)) {
        args = {
            configuration: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        configuration: args.configuration,
    }

    return DisableShareGatewayController.definition.url
            .replace('{configuration}', parsedArgs.configuration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\DisableShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/DisableShareGatewayController.php:21
* @route '/sharing/gateways/{configuration}'
*/
DisableShareGatewayController.delete = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: DisableShareGatewayController.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Sharing\DisableShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/DisableShareGatewayController.php:21
* @route '/sharing/gateways/{configuration}'
*/
const DisableShareGatewayControllerForm = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DisableShareGatewayController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\DisableShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/DisableShareGatewayController.php:21
* @route '/sharing/gateways/{configuration}'
*/
DisableShareGatewayControllerForm.delete = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DisableShareGatewayController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

DisableShareGatewayController.form = DisableShareGatewayControllerForm

export default DisableShareGatewayController