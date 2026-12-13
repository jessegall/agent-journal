import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\SignIn\ConfirmSignInCodeController::__invoke
* @see app/Http/Controllers/SignIn/ConfirmSignInCodeController.php:31
* @route '/login/code'
*/
const ConfirmSignInCodeController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConfirmSignInCodeController.url(options),
    method: 'post',
})

ConfirmSignInCodeController.definition = {
    methods: ["post"],
    url: '/login/code',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SignIn\ConfirmSignInCodeController::__invoke
* @see app/Http/Controllers/SignIn/ConfirmSignInCodeController.php:31
* @route '/login/code'
*/
ConfirmSignInCodeController.url = (options?: RouteQueryOptions) => {
    return ConfirmSignInCodeController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SignIn\ConfirmSignInCodeController::__invoke
* @see app/Http/Controllers/SignIn/ConfirmSignInCodeController.php:31
* @route '/login/code'
*/
ConfirmSignInCodeController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConfirmSignInCodeController.url(options),
    method: 'post',
})

export default ConfirmSignInCodeController