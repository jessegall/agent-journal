import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountNameController.php:19
* @route '/account-setup/name'
*/
const SaveAccountNameController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveAccountNameController.url(options),
    method: 'post',
})

SaveAccountNameController.definition = {
    methods: ["post"],
    url: '/account-setup/name',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountNameController.php:19
* @route '/account-setup/name'
*/
SaveAccountNameController.url = (options?: RouteQueryOptions) => {
    return SaveAccountNameController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountNameController.php:19
* @route '/account-setup/name'
*/
SaveAccountNameController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveAccountNameController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountNameController.php:19
* @route '/account-setup/name'
*/
const SaveAccountNameControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveAccountNameController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountNameController.php:19
* @route '/account-setup/name'
*/
SaveAccountNameControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveAccountNameController.url(options),
    method: 'post',
})

SaveAccountNameController.form = SaveAccountNameControllerForm

export default SaveAccountNameController