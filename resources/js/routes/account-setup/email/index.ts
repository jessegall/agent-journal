import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountEmailController.php:19
* @route '/account-setup/email'
*/
export const save = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(options),
    method: 'post',
})

save.definition = {
    methods: ["post"],
    url: '/account-setup/email',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountEmailController.php:19
* @route '/account-setup/email'
*/
save.url = (options?: RouteQueryOptions) => {
    return save.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountEmailController.php:19
* @route '/account-setup/email'
*/
save.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountEmailController.php:19
* @route '/account-setup/email'
*/
const saveForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountEmailController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountEmailController.php:19
* @route '/account-setup/email'
*/
saveForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(options),
    method: 'post',
})

save.form = saveForm

const email = {
    save: Object.assign(save, save),
}

export default email