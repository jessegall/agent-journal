import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Web\LoginController::__invoke
* @see app/Http/Controllers/Web/LoginController.php:16
* @route '/login'
*/
const LoginController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: LoginController.url(options),
    method: 'get',
})

LoginController.definition = {
    methods: ["get","head"],
    url: '/login',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\LoginController::__invoke
* @see app/Http/Controllers/Web/LoginController.php:16
* @route '/login'
*/
LoginController.url = (options?: RouteQueryOptions) => {
    return LoginController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\LoginController::__invoke
* @see app/Http/Controllers/Web/LoginController.php:16
* @route '/login'
*/
LoginController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: LoginController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\LoginController::__invoke
* @see app/Http/Controllers/Web/LoginController.php:16
* @route '/login'
*/
LoginController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: LoginController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\LoginController::__invoke
* @see app/Http/Controllers/Web/LoginController.php:16
* @route '/login'
*/
const LoginControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: LoginController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\LoginController::__invoke
* @see app/Http/Controllers/Web/LoginController.php:16
* @route '/login'
*/
LoginControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: LoginController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\LoginController::__invoke
* @see app/Http/Controllers/Web/LoginController.php:16
* @route '/login'
*/
LoginControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: LoginController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

LoginController.form = LoginControllerForm

export default LoginController