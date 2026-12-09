import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\AccountSetup\CreateFirstAccountController::__invoke
* @see app/Http/Controllers/AccountSetup/CreateFirstAccountController.php:27
* @route '/account-setup/password'
*/
const CreateFirstAccountController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateFirstAccountController.url(options),
    method: 'post',
})

CreateFirstAccountController.definition = {
    methods: ["post"],
    url: '/account-setup/password',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\AccountSetup\CreateFirstAccountController::__invoke
* @see app/Http/Controllers/AccountSetup/CreateFirstAccountController.php:27
* @route '/account-setup/password'
*/
CreateFirstAccountController.url = (options?: RouteQueryOptions) => {
    return CreateFirstAccountController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\CreateFirstAccountController::__invoke
* @see app/Http/Controllers/AccountSetup/CreateFirstAccountController.php:27
* @route '/account-setup/password'
*/
CreateFirstAccountController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateFirstAccountController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\AccountSetup\CreateFirstAccountController::__invoke
* @see app/Http/Controllers/AccountSetup/CreateFirstAccountController.php:27
* @route '/account-setup/password'
*/
const CreateFirstAccountControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateFirstAccountController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\AccountSetup\CreateFirstAccountController::__invoke
* @see app/Http/Controllers/AccountSetup/CreateFirstAccountController.php:27
* @route '/account-setup/password'
*/
CreateFirstAccountControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateFirstAccountController.url(options),
    method: 'post',
})

CreateFirstAccountController.form = CreateFirstAccountControllerForm

export default CreateFirstAccountController