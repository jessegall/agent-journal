import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\CreateAccountController::__invoke
* @see app/Http/Controllers/Setup/CreateAccountController.php:33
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
* @see app/Http/Controllers/Setup/CreateAccountController.php:33
* @route '/setup/accounts'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\CreateAccountController::__invoke
* @see app/Http/Controllers/Setup/CreateAccountController.php:33
* @route '/setup/accounts'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

const accounts = {
    store: Object.assign(store, store),
}

export default accounts