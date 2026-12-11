import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\CreateAccountController::__invoke
* @see Http/Controllers/Setup/CreateAccountController.php:33
* @route '/setup/accounts'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/setup/accounts',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setup\CreateAccountController::__invoke
* @see Http/Controllers/Setup/CreateAccountController.php:33
* @route '/setup/accounts'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\CreateAccountController::__invoke
* @see Http/Controllers/Setup/CreateAccountController.php:33
* @route '/setup/accounts'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\CreateAccountController::__invoke
* @see Http/Controllers/Setup/CreateAccountController.php:33
* @route '/setup/accounts'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\CreateAccountController::__invoke
* @see Http/Controllers/Setup/CreateAccountController.php:33
* @route '/setup/accounts'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const accounts = {
    store: Object.assign(store, store),
}

export default accounts