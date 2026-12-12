import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\SignIn\ConfirmSignInCodeController::__invoke
* @see Http/Controllers/SignIn/ConfirmSignInCodeController.php:31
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
* @see Http/Controllers/SignIn/ConfirmSignInCodeController.php:31
* @route '/login/code'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SignIn\ConfirmSignInCodeController::__invoke
* @see Http/Controllers/SignIn/ConfirmSignInCodeController.php:31
* @route '/login/code'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignIn\ConfirmSignInCodeController::__invoke
* @see Http/Controllers/SignIn/ConfirmSignInCodeController.php:31
* @route '/login/code'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignIn\ConfirmSignInCodeController::__invoke
* @see Http/Controllers/SignIn/ConfirmSignInCodeController.php:31
* @route '/login/code'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const code = {
    store: Object.assign(store, store),
}

export default code