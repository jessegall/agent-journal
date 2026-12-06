import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\CancelSignInController::__invoke
* @see app/Http/Controllers/CancelSignInController.php:21
* @route '/accounts/sign-ins/{attempt}/cancel'
*/
const CancelSignInController = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelSignInController.url(args, options),
    method: 'post',
})

CancelSignInController.definition = {
    methods: ["post"],
    url: '/accounts/sign-ins/{attempt}/cancel',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CancelSignInController::__invoke
* @see app/Http/Controllers/CancelSignInController.php:21
* @route '/accounts/sign-ins/{attempt}/cancel'
*/
CancelSignInController.url = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return CancelSignInController.definition.url
            .replace('{attempt}', parsedArgs.attempt.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\CancelSignInController::__invoke
* @see app/Http/Controllers/CancelSignInController.php:21
* @route '/accounts/sign-ins/{attempt}/cancel'
*/
CancelSignInController.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelSignInController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CancelSignInController::__invoke
* @see app/Http/Controllers/CancelSignInController.php:21
* @route '/accounts/sign-ins/{attempt}/cancel'
*/
const CancelSignInControllerForm = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelSignInController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CancelSignInController::__invoke
* @see app/Http/Controllers/CancelSignInController.php:21
* @route '/accounts/sign-ins/{attempt}/cancel'
*/
CancelSignInControllerForm.post = (args: { attempt: string | number } | [attempt: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelSignInController.url(args, options),
    method: 'post',
})

CancelSignInController.form = CancelSignInControllerForm

export default CancelSignInController