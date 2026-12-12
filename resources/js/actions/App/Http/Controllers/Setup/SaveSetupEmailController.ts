import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\SaveSetupEmailController::__invoke
* @see Http/Controllers/Setup/SaveSetupEmailController.php:19
* @route '/setup/email'
*/
const SaveSetupEmailController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveSetupEmailController.url(options),
    method: 'post',
})

SaveSetupEmailController.definition = {
    methods: ["post"],
    url: '/setup/email',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setup\SaveSetupEmailController::__invoke
* @see Http/Controllers/Setup/SaveSetupEmailController.php:19
* @route '/setup/email'
*/
SaveSetupEmailController.url = (options?: RouteQueryOptions) => {
    return SaveSetupEmailController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\SaveSetupEmailController::__invoke
* @see Http/Controllers/Setup/SaveSetupEmailController.php:19
* @route '/setup/email'
*/
SaveSetupEmailController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveSetupEmailController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\SaveSetupEmailController::__invoke
* @see Http/Controllers/Setup/SaveSetupEmailController.php:19
* @route '/setup/email'
*/
const SaveSetupEmailControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveSetupEmailController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\SaveSetupEmailController::__invoke
* @see Http/Controllers/Setup/SaveSetupEmailController.php:19
* @route '/setup/email'
*/
SaveSetupEmailControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveSetupEmailController.url(options),
    method: 'post',
})

SaveSetupEmailController.form = SaveSetupEmailControllerForm

export default SaveSetupEmailController