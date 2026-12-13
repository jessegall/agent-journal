import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\SignIn\SignInController::__invoke
* @see app/Http/Controllers/SignIn/SignInController.php:28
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
* @see app/Http/Controllers/SignIn/SignInController.php:28
* @route '/login'
*/
SignInController.url = (options?: RouteQueryOptions) => {
    return SignInController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SignIn\SignInController::__invoke
* @see app/Http/Controllers/SignIn/SignInController.php:28
* @route '/login'
*/
SignInController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SignInController.url(options),
    method: 'post',
})

export default SignInController