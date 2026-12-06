import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\StartSignInController::__invoke
* @see app/Http/Controllers/StartSignInController.php:20
* @route '/accounts/sign-ins'
*/
const StartSignInController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartSignInController.url(options),
    method: 'post',
})

StartSignInController.definition = {
    methods: ["post"],
    url: '/accounts/sign-ins',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\StartSignInController::__invoke
* @see app/Http/Controllers/StartSignInController.php:20
* @route '/accounts/sign-ins'
*/
StartSignInController.url = (options?: RouteQueryOptions) => {
    return StartSignInController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\StartSignInController::__invoke
* @see app/Http/Controllers/StartSignInController.php:20
* @route '/accounts/sign-ins'
*/
StartSignInController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartSignInController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\StartSignInController::__invoke
* @see app/Http/Controllers/StartSignInController.php:20
* @route '/accounts/sign-ins'
*/
const StartSignInControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartSignInController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\StartSignInController::__invoke
* @see app/Http/Controllers/StartSignInController.php:20
* @route '/accounts/sign-ins'
*/
StartSignInControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartSignInController.url(options),
    method: 'post',
})

StartSignInController.form = StartSignInControllerForm

export default StartSignInController