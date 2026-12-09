import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountNameController.php:19
* @route '/account-setup/name'
*/
export const save = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(options),
    method: 'post',
})

save.definition = {
    methods: ["post"],
    url: '/account-setup/name',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountNameController.php:19
* @route '/account-setup/name'
*/
save.url = (options?: RouteQueryOptions) => {
    return save.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountNameController.php:19
* @route '/account-setup/name'
*/
save.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountNameController.php:19
* @route '/account-setup/name'
*/
const saveForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\AccountSetup\SaveAccountNameController::__invoke
* @see app/Http/Controllers/AccountSetup/SaveAccountNameController.php:19
* @route '/account-setup/name'
*/
saveForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: save.url(options),
    method: 'post',
})

save.form = saveForm

const name = {
    save: Object.assign(save, save),
}

export default name