import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\SignIn\SignInController::__invoke
* @see app/Http/Controllers/SignIn/SignInController.php:23
* @route '/login'
*/
const SignInController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SignInController.url(options),
    method: 'post',
})

SignInController.definition = {
    methods: ["post"],
    url: '/login',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SignIn\SignInController::__invoke
* @see app/Http/Controllers/SignIn/SignInController.php:23
* @route '/login'
*/
SignInController.url = (options?: RouteQueryOptions) => {
    return SignInController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SignIn\SignInController::__invoke
* @see app/Http/Controllers/SignIn/SignInController.php:23
* @route '/login'
*/
SignInController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SignInController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignIn\SignInController::__invoke
* @see app/Http/Controllers/SignIn/SignInController.php:23
* @route '/login'
*/
const SignInControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SignInController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignIn\SignInController::__invoke
* @see app/Http/Controllers/SignIn/SignInController.php:23
* @route '/login'
*/
SignInControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SignInController.url(options),
    method: 'post',
})

SignInController.form = SignInControllerForm

export default SignInController