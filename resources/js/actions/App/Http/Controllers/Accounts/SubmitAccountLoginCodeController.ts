import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Accounts\SubmitAccountLoginCodeController::__invoke
* @see Http/Controllers/Accounts/SubmitAccountLoginCodeController.php:28
* @route '/accounts/logins/{login}/code'
*/
const SubmitAccountLoginCodeController = (args: { login: string | number } | [login: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SubmitAccountLoginCodeController.url(args, options),
    method: 'post',
})

SubmitAccountLoginCodeController.definition = {
    methods: ["post"],
    url: '/accounts/logins/{login}/code',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Accounts\SubmitAccountLoginCodeController::__invoke
* @see Http/Controllers/Accounts/SubmitAccountLoginCodeController.php:28
* @route '/accounts/logins/{login}/code'
*/
SubmitAccountLoginCodeController.url = (args: { login: string | number } | [login: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return SubmitAccountLoginCodeController.definition.url
            .replace('{login}', parsedArgs.login.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Accounts\SubmitAccountLoginCodeController::__invoke
* @see Http/Controllers/Accounts/SubmitAccountLoginCodeController.php:28
* @route '/accounts/logins/{login}/code'
*/
SubmitAccountLoginCodeController.post = (args: { login: string | number } | [login: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SubmitAccountLoginCodeController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Accounts\SubmitAccountLoginCodeController::__invoke
* @see Http/Controllers/Accounts/SubmitAccountLoginCodeController.php:28
* @route '/accounts/logins/{login}/code'
*/
const SubmitAccountLoginCodeControllerForm = (args: { login: string | number } | [login: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SubmitAccountLoginCodeController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Accounts\SubmitAccountLoginCodeController::__invoke
* @see Http/Controllers/Accounts/SubmitAccountLoginCodeController.php:28
* @route '/accounts/logins/{login}/code'
*/
SubmitAccountLoginCodeControllerForm.post = (args: { login: string | number } | [login: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SubmitAccountLoginCodeController.url(args, options),
    method: 'post',
})

SubmitAccountLoginCodeController.form = SubmitAccountLoginCodeControllerForm

export default SubmitAccountLoginCodeController