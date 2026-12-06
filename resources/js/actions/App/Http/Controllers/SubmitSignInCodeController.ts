import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\SubmitSignInCodeController::__invoke
* @see app/Http/Controllers/SubmitSignInCodeController.php:20
* @route '/accounts/sign-ins/{attempt}/code'
*/
const SubmitSignInCodeController = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SubmitSignInCodeController.url(args, options),
    method: 'post',
})

SubmitSignInCodeController.definition = {
    methods: ["post"],
    url: '/accounts/sign-ins/{attempt}/code',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SubmitSignInCodeController::__invoke
* @see app/Http/Controllers/SubmitSignInCodeController.php:20
* @route '/accounts/sign-ins/{attempt}/code'
*/
SubmitSignInCodeController.url = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return SubmitSignInCodeController.definition.url
            .replace('{attempt}', parsedArgs.attempt.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SubmitSignInCodeController::__invoke
* @see app/Http/Controllers/SubmitSignInCodeController.php:20
* @route '/accounts/sign-ins/{attempt}/code'
*/
SubmitSignInCodeController.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SubmitSignInCodeController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SubmitSignInCodeController::__invoke
* @see app/Http/Controllers/SubmitSignInCodeController.php:20
* @route '/accounts/sign-ins/{attempt}/code'
*/
const SubmitSignInCodeControllerForm = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SubmitSignInCodeController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SubmitSignInCodeController::__invoke
* @see app/Http/Controllers/SubmitSignInCodeController.php:20
* @route '/accounts/sign-ins/{attempt}/code'
*/
SubmitSignInCodeControllerForm.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SubmitSignInCodeController.url(args, options),
    method: 'post',
})

SubmitSignInCodeController.form = SubmitSignInCodeControllerForm

export default SubmitSignInCodeController