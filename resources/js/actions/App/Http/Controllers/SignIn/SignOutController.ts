import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\SignIn\SignOutController::__invoke
* @see app/Http/Controllers/SignIn/SignOutController.php:22
* @route '/logout'
*/
const SignOutController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SignOutController.url(options),
    method: 'post',
})

SignOutController.definition = {
    methods: ["post"],
    url: '/logout',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SignIn\SignOutController::__invoke
* @see app/Http/Controllers/SignIn/SignOutController.php:22
* @route '/logout'
*/
SignOutController.url = (options?: RouteQueryOptions) => {
    return SignOutController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SignIn\SignOutController::__invoke
* @see app/Http/Controllers/SignIn/SignOutController.php:22
* @route '/logout'
*/
SignOutController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SignOutController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignIn\SignOutController::__invoke
* @see app/Http/Controllers/SignIn/SignOutController.php:22
* @route '/logout'
*/
const SignOutControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SignOutController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignIn\SignOutController::__invoke
* @see app/Http/Controllers/SignIn/SignOutController.php:22
* @route '/logout'
*/
SignOutControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SignOutController.url(options),
    method: 'post',
})

SignOutController.form = SignOutControllerForm

export default SignOutController