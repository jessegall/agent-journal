import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Accounts\CancelAccountLoginController::__invoke
* @route '/accounts/logins/{login}/cancel'
*/
const CancelAccountLoginController = (args: { login: string | number } | [login: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelAccountLoginController.url(args, options),
    method: 'post',
})

CancelAccountLoginController.definition = {
    methods: ["post"],
    url: '/accounts/logins/{login}/cancel',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Accounts\CancelAccountLoginController::__invoke
* @route '/accounts/logins/{login}/cancel'
*/
CancelAccountLoginController.url = (args: { login: string | number } | [login: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { login: args }
    }

    if (Array.isArray(args)) {
        args = {
            login: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        login: args.login,
    }

    return CancelAccountLoginController.definition.url
            .replace('{login}', parsedArgs.login.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Accounts\CancelAccountLoginController::__invoke
* @route '/accounts/logins/{login}/cancel'
*/
CancelAccountLoginController.post = (args: { login: string | number } | [login: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelAccountLoginController.url(args, options),
    method: 'post',
})

export default CancelAccountLoginController