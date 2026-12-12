import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Accounts\StartAccountLoginController::__invoke
* @see Http/Controllers/Accounts/StartAccountLoginController.php:28
* @route '/accounts/logins'
*/
const StartAccountLoginController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartAccountLoginController.url(options),
    method: 'post',
})

StartAccountLoginController.definition = {
    methods: ["post"],
    url: '/accounts/logins',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Accounts\StartAccountLoginController::__invoke
* @see Http/Controllers/Accounts/StartAccountLoginController.php:28
* @route '/accounts/logins'
*/
StartAccountLoginController.url = (options?: RouteQueryOptions) => {
    return StartAccountLoginController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Accounts\StartAccountLoginController::__invoke
* @see Http/Controllers/Accounts/StartAccountLoginController.php:28
* @route '/accounts/logins'
*/
StartAccountLoginController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartAccountLoginController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Accounts\StartAccountLoginController::__invoke
* @see Http/Controllers/Accounts/StartAccountLoginController.php:28
* @route '/accounts/logins'
*/
const StartAccountLoginControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartAccountLoginController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Accounts\StartAccountLoginController::__invoke
* @see Http/Controllers/Accounts/StartAccountLoginController.php:28
* @route '/accounts/logins'
*/
StartAccountLoginControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartAccountLoginController.url(options),
    method: 'post',
})

StartAccountLoginController.form = StartAccountLoginControllerForm

export default StartAccountLoginController