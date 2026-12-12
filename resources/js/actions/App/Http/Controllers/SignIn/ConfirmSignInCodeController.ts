import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\SignIn\ConfirmSignInCodeController::__invoke
* @see Http/Controllers/SignIn/ConfirmSignInCodeController.php:31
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
* @see Http/Controllers/SignIn/ConfirmSignInCodeController.php:31
* @route '/login/code'
*/
ConfirmSignInCodeController.url = (options?: RouteQueryOptions) => {
    return ConfirmSignInCodeController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SignIn\ConfirmSignInCodeController::__invoke
* @see Http/Controllers/SignIn/ConfirmSignInCodeController.php:31
* @route '/login/code'
*/
ConfirmSignInCodeController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConfirmSignInCodeController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignIn\ConfirmSignInCodeController::__invoke
* @see Http/Controllers/SignIn/ConfirmSignInCodeController.php:31
* @route '/login/code'
*/
const ConfirmSignInCodeControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConfirmSignInCodeController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignIn\ConfirmSignInCodeController::__invoke
* @see Http/Controllers/SignIn/ConfirmSignInCodeController.php:31
* @route '/login/code'
*/
ConfirmSignInCodeControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConfirmSignInCodeController.url(options),
    method: 'post',
})

ConfirmSignInCodeController.form = ConfirmSignInCodeControllerForm

export default ConfirmSignInCodeController