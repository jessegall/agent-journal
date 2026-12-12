import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\ConfirmTwoStepController::__invoke
* @see Http/Controllers/Setup/ConfirmTwoStepController.php:30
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
* @see Http/Controllers/Setup/ConfirmTwoStepController.php:30
* @route '/setup/scan'
*/
ConfirmTwoStepController.url = (options?: RouteQueryOptions) => {
    return ConfirmTwoStepController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\ConfirmTwoStepController::__invoke
* @see Http/Controllers/Setup/ConfirmTwoStepController.php:30
* @route '/setup/scan'
*/
ConfirmTwoStepController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConfirmTwoStepController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\ConfirmTwoStepController::__invoke
* @see Http/Controllers/Setup/ConfirmTwoStepController.php:30
* @route '/setup/scan'
*/
const ConfirmTwoStepControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConfirmTwoStepController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\ConfirmTwoStepController::__invoke
* @see Http/Controllers/Setup/ConfirmTwoStepController.php:30
* @route '/setup/scan'
*/
ConfirmTwoStepControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConfirmTwoStepController.url(options),
    method: 'post',
})

ConfirmTwoStepController.form = ConfirmTwoStepControllerForm

export default ConfirmTwoStepController