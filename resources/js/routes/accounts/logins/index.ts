import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Accounts\StartAccountLoginController::__invoke
* @see app/Http/Controllers/Accounts/StartAccountLoginController.php:30
* @route '/accounts/logins'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/accounts/logins',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Accounts\StartAccountLoginController::__invoke
* @see app/Http/Controllers/Accounts/StartAccountLoginController.php:30
* @route '/accounts/logins'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Accounts\StartAccountLoginController::__invoke
* @see app/Http/Controllers/Accounts/StartAccountLoginController.php:30
* @route '/accounts/logins'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Accounts\SubmitAccountLoginCodeController::__invoke
* @see app/Http/Controllers/Accounts/SubmitAccountLoginCodeController.php:28
* @route '/accounts/logins/{login}/code'
*/
export const code = (args: { login: string | number } | [login: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: code.url(args, options),
    method: 'post',
})

code.definition = {
    methods: ["post"],
    url: '/accounts/logins/{login}/code',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Accounts\SubmitAccountLoginCodeController::__invoke
* @see app/Http/Controllers/Accounts/SubmitAccountLoginCodeController.php:28
* @route '/accounts/logins/{login}/code'
*/
code.url = (args: { login: string | number } | [login: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return code.definition.url
            .replace('{login}', parsedArgs.login.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Accounts\SubmitAccountLoginCodeController::__invoke
* @see app/Http/Controllers/Accounts/SubmitAccountLoginCodeController.php:28
* @route '/accounts/logins/{login}/code'
*/
code.post = (args: { login: string | number } | [login: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: code.url(args, options),
    method: 'post',
})

const logins = {
    store: Object.assign(store, store),
    code: Object.assign(code, code),
}

export default logins