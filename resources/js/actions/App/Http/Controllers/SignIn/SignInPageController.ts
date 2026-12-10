import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\SignIn\SignInPageController::__invoke
* @see Http/Controllers/SignIn/SignInPageController.php:15
* @route '/login'
*/
const SignInPageController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SignInPageController.url(options),
    method: 'get',
})

SignInPageController.definition = {
    methods: ["get","head"],
    url: '/login',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SignIn\SignInPageController::__invoke
* @see Http/Controllers/SignIn/SignInPageController.php:15
* @route '/login'
*/
SignInPageController.url = (options?: RouteQueryOptions) => {
    return SignInPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SignIn\SignInPageController::__invoke
* @see Http/Controllers/SignIn/SignInPageController.php:15
* @route '/login'
*/
SignInPageController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SignInPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SignIn\SignInPageController::__invoke
* @see Http/Controllers/SignIn/SignInPageController.php:15
* @route '/login'
*/
SignInPageController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SignInPageController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\SignIn\SignInPageController::__invoke
* @see Http/Controllers/SignIn/SignInPageController.php:15
* @route '/login'
*/
const SignInPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SignInPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SignIn\SignInPageController::__invoke
* @see Http/Controllers/SignIn/SignInPageController.php:15
* @route '/login'
*/
SignInPageControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SignInPageController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\SignIn\SignInPageController::__invoke
* @see Http/Controllers/SignIn/SignInPageController.php:15
* @route '/login'
*/
SignInPageControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SignInPageController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SignInPageController.form = SignInPageControllerForm

export default SignInPageController