import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Sharing\ConfigureShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/ConfigureShareGatewayController.php:22
* @route '/sharing/gateways'
*/
const ConfigureShareGatewayController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConfigureShareGatewayController.url(options),
    method: 'post',
})

ConfigureShareGatewayController.definition = {
    methods: ["post"],
    url: '/sharing/gateways',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Sharing\ConfigureShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/ConfigureShareGatewayController.php:22
* @route '/sharing/gateways'
*/
ConfigureShareGatewayController.url = (options?: RouteQueryOptions) => {
    return ConfigureShareGatewayController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\ConfigureShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/ConfigureShareGatewayController.php:22
* @route '/sharing/gateways'
*/
ConfigureShareGatewayController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConfigureShareGatewayController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\ConfigureShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/ConfigureShareGatewayController.php:22
* @route '/sharing/gateways'
*/
const ConfigureShareGatewayControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConfigureShareGatewayController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\ConfigureShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/ConfigureShareGatewayController.php:22
* @route '/sharing/gateways'
*/
ConfigureShareGatewayControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConfigureShareGatewayController.url(options),
    method: 'post',
})

ConfigureShareGatewayController.form = ConfigureShareGatewayControllerForm

export default ConfigureShareGatewayController