import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\SignIn\ConfirmSignInCodeController::__invoke
* @see app/Http/Controllers/SignIn/ConfirmSignInCodeController.php:31
* @route '/login/code'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/login/code',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SignIn\ConfirmSignInCodeController::__invoke
* @see app/Http/Controllers/SignIn/ConfirmSignInCodeController.php:31
* @route '/login/code'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SignIn\ConfirmSignInCodeController::__invoke
* @see app/Http/Controllers/SignIn/ConfirmSignInCodeController.php:31
* @route '/login/code'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

const code = {
    store: Object.assign(store, store),
}

export default code