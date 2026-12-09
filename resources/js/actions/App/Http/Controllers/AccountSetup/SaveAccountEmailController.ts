import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountEmailController.php:19
* @route '/account-setup/email'
*/
const SaveAccountEmailController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveAccountEmailController.url(options),
    method: 'post',
})

SaveAccountEmailController.definition = {
    methods: ["post"],
    url: '/account-setup/email',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountEmailController.php:19
* @route '/account-setup/email'
*/
SaveAccountEmailController.url = (options?: RouteQueryOptions) => {
    return SaveAccountEmailController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountEmailController.php:19
* @route '/account-setup/email'
*/
SaveAccountEmailController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveAccountEmailController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountEmailController.php:19
* @route '/account-setup/email'
*/
const SaveAccountEmailControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveAccountEmailController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountEmailController.php:19
* @route '/account-setup/email'
*/
SaveAccountEmailControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveAccountEmailController.url(options),
    method: 'post',
})

SaveAccountEmailController.form = SaveAccountEmailControllerForm

export default SaveAccountEmailController