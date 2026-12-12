import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\StartLocalProjectSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/StartLocalProjectSetupController.php:33
* @route '/setup/local'
*/
const StartLocalProjectSetupController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartLocalProjectSetupController.url(options),
    method: 'post',
})

StartLocalProjectSetupController.definition = {
    methods: ["post"],
    url: '/setup/local',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\StartLocalProjectSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/StartLocalProjectSetupController.php:33
* @route '/setup/local'
*/
StartLocalProjectSetupController.url = (options?: RouteQueryOptions) => {
    return StartLocalProjectSetupController.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\StartLocalProjectSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/StartLocalProjectSetupController.php:33
* @route '/setup/local'
*/
StartLocalProjectSetupController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartLocalProjectSetupController.url(options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\StartLocalProjectSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/StartLocalProjectSetupController.php:33
* @route '/setup/local'
*/
const StartLocalProjectSetupControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartLocalProjectSetupController.url(options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\StartLocalProjectSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/StartLocalProjectSetupController.php:33
* @route '/setup/local'
*/
StartLocalProjectSetupControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartLocalProjectSetupController.url(options),
    method: 'post',
})

StartLocalProjectSetupController.form = StartLocalProjectSetupControllerForm

export default StartLocalProjectSetupController