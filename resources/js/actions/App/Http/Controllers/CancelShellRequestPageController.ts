import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\CancelShellRequestPageController::__invoke
* @see app/Http/Controllers/CancelShellRequestPageController.php:16
* @route '/processes/requests/{request}/cancellation'
*/
const CancelShellRequestPageController = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelShellRequestPageController.url(args, options),
    method: 'post',
})

CancelShellRequestPageController.definition = {
    methods: ["post"],
    url: '/processes/requests/{request}/cancellation',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CancelShellRequestPageController::__invoke
* @see app/Http/Controllers/CancelShellRequestPageController.php:16
* @route '/processes/requests/{request}/cancellation'
*/
CancelShellRequestPageController.url = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { request: args }
    }

    if (Array.isArray(args)) {
        args = {
            request: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        request: args.request,
    }

    return CancelShellRequestPageController.definition.url
            .replace('{request}', parsedArgs.request.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\CancelShellRequestPageController::__invoke
* @see app/Http/Controllers/CancelShellRequestPageController.php:16
* @route '/processes/requests/{request}/cancellation'
*/
CancelShellRequestPageController.post = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelShellRequestPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CancelShellRequestPageController::__invoke
* @see app/Http/Controllers/CancelShellRequestPageController.php:16
* @route '/processes/requests/{request}/cancellation'
*/
const CancelShellRequestPageControllerForm = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelShellRequestPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CancelShellRequestPageController::__invoke
* @see app/Http/Controllers/CancelShellRequestPageController.php:16
* @route '/processes/requests/{request}/cancellation'
*/
CancelShellRequestPageControllerForm.post = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelShellRequestPageController.url(args, options),
    method: 'post',
})

CancelShellRequestPageController.form = CancelShellRequestPageControllerForm

export default CancelShellRequestPageController