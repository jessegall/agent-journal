import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\ConfirmTwoStepController::__invoke
* @see app/Http/Controllers/Setup/ConfirmTwoStepController.php:33
* @route '/setup/scan'
*/
const ConfirmTwoStepController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConfirmTwoStepController.url(options),
    method: 'post',
})

ConfirmTwoStepController.definition = {
    methods: ["post"],
    url: '/setup/scan',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setup\ConfirmTwoStepController::__invoke
* @see app/Http/Controllers/Setup/ConfirmTwoStepController.php:33
* @route '/setup/scan'
*/
ConfirmTwoStepController.url = (options?: RouteQueryOptions) => {
    return ConfirmTwoStepController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\ConfirmTwoStepController::__invoke
* @see app/Http/Controllers/Setup/ConfirmTwoStepController.php:33
* @route '/setup/scan'
*/
ConfirmTwoStepController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConfirmTwoStepController.url(options),
    method: 'post',
})

export default ConfirmTwoStepController