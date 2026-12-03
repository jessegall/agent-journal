import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\SignInAgainController::__invoke
* @see app/Http/Controllers/SignInAgainController.php:22
* @route '/accounts/{account}/sign-in-again'
*/
const SignInAgainController = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SignInAgainController.url(args, options),
    method: 'post',
})

SignInAgainController.definition = {
    methods: ["post"],
    url: '/accounts/{account}/sign-in-again',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SignInAgainController::__invoke
* @see app/Http/Controllers/SignInAgainController.php:22
* @route '/accounts/{account}/sign-in-again'
*/
SignInAgainController.url = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { account: args }
    }

    if (Array.isArray(args)) {
        args = {
            account: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        account: args.account,
    }

    return SignInAgainController.definition.url
            .replace('{account}', parsedArgs.account.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SignInAgainController::__invoke
* @see app/Http/Controllers/SignInAgainController.php:22
* @route '/accounts/{account}/sign-in-again'
*/
SignInAgainController.post = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SignInAgainController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignInAgainController::__invoke
* @see app/Http/Controllers/SignInAgainController.php:22
* @route '/accounts/{account}/sign-in-again'
*/
const SignInAgainControllerForm = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SignInAgainController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignInAgainController::__invoke
* @see app/Http/Controllers/SignInAgainController.php:22
* @route '/accounts/{account}/sign-in-again'
*/
SignInAgainControllerForm.post = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SignInAgainController.url(args, options),
    method: 'post',
})

SignInAgainController.form = SignInAgainControllerForm

export default SignInAgainController