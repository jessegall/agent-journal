import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Sharing\MakeShareGatewayDefaultController::__invoke
* @see app/Http/Controllers/Sharing/MakeShareGatewayDefaultController.php:20
* @route '/sharing/gateways/{configuration}/default'
*/
const MakeShareGatewayDefaultController = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: MakeShareGatewayDefaultController.url(args, options),
    method: 'post',
})

MakeShareGatewayDefaultController.definition = {
    methods: ["post"],
    url: '/sharing/gateways/{configuration}/default',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Sharing\MakeShareGatewayDefaultController::__invoke
* @see app/Http/Controllers/Sharing/MakeShareGatewayDefaultController.php:20
* @route '/sharing/gateways/{configuration}/default'
*/
MakeShareGatewayDefaultController.url = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return MakeShareGatewayDefaultController.definition.url
            .replace('{configuration}', parsedArgs.configuration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\MakeShareGatewayDefaultController::__invoke
* @see app/Http/Controllers/Sharing/MakeShareGatewayDefaultController.php:20
* @route '/sharing/gateways/{configuration}/default'
*/
MakeShareGatewayDefaultController.post = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: MakeShareGatewayDefaultController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\MakeShareGatewayDefaultController::__invoke
* @see app/Http/Controllers/Sharing/MakeShareGatewayDefaultController.php:20
* @route '/sharing/gateways/{configuration}/default'
*/
const MakeShareGatewayDefaultControllerForm = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: MakeShareGatewayDefaultController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\MakeShareGatewayDefaultController::__invoke
* @see app/Http/Controllers/Sharing/MakeShareGatewayDefaultController.php:20
* @route '/sharing/gateways/{configuration}/default'
*/
MakeShareGatewayDefaultControllerForm.post = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: MakeShareGatewayDefaultController.url(args, options),
    method: 'post',
})

MakeShareGatewayDefaultController.form = MakeShareGatewayDefaultControllerForm

export default MakeShareGatewayDefaultController