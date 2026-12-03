import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\SignInChallengeController::__invoke
* @see app/Http/Controllers/SignInChallengeController.php:16
* @route '/accounts/sign-ins/{attempt}/challenge'
*/
const SignInChallengeController = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SignInChallengeController.url(args, options),
    method: 'post',
})

SignInChallengeController.definition = {
    methods: ["post"],
    url: '/accounts/sign-ins/{attempt}/challenge',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SignInChallengeController::__invoke
* @see app/Http/Controllers/SignInChallengeController.php:16
* @route '/accounts/sign-ins/{attempt}/challenge'
*/
SignInChallengeController.url = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { attempt: args }
    }

    if (Array.isArray(args)) {
        args = {
            attempt: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        attempt: args.attempt,
    }

    return SignInChallengeController.definition.url
            .replace('{attempt}', parsedArgs.attempt.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SignInChallengeController::__invoke
* @see app/Http/Controllers/SignInChallengeController.php:16
* @route '/accounts/sign-ins/{attempt}/challenge'
*/
SignInChallengeController.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SignInChallengeController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignInChallengeController::__invoke
* @see app/Http/Controllers/SignInChallengeController.php:16
* @route '/accounts/sign-ins/{attempt}/challenge'
*/
const SignInChallengeControllerForm = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SignInChallengeController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SignInChallengeController::__invoke
* @see app/Http/Controllers/SignInChallengeController.php:16
* @route '/accounts/sign-ins/{attempt}/challenge'
*/
SignInChallengeControllerForm.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SignInChallengeController.url(args, options),
    method: 'post',
})

SignInChallengeController.form = SignInChallengeControllerForm

export default SignInChallengeController