import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\SaveSetupEmailController::__invoke
* @see Http/Controllers/Setup/SaveSetupEmailController.php:19
* @route '/setup/email'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/setup/email',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setup\SaveSetupEmailController::__invoke
* @see Http/Controllers/Setup/SaveSetupEmailController.php:19
* @route '/setup/email'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\SaveSetupEmailController::__invoke
* @see Http/Controllers/Setup/SaveSetupEmailController.php:19
* @route '/setup/email'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\SaveSetupEmailController::__invoke
* @see Http/Controllers/Setup/SaveSetupEmailController.php:19
* @route '/setup/email'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\SaveSetupEmailController::__invoke
* @see Http/Controllers/Setup/SaveSetupEmailController.php:19
* @route '/setup/email'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const email = {
    store: Object.assign(store, store),
}

export default email