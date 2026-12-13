import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Accounts\StartAccountLoginController::__invoke
* @see app/Http/Controllers/Accounts/StartAccountLoginController.php:30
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
* @see app/Http/Controllers/Accounts/StartAccountLoginController.php:30
* @route '/accounts/logins'
*/
StartAccountLoginController.url = (options?: RouteQueryOptions) => {
    return StartAccountLoginController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Accounts\StartAccountLoginController::__invoke
* @see app/Http/Controllers/Accounts/StartAccountLoginController.php:30
* @route '/accounts/logins'
*/
StartAccountLoginController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartAccountLoginController.url(options),
    method: 'post',
})

export default StartAccountLoginController