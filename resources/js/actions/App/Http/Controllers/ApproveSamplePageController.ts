import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ApproveSamplePageController::__invoke
* @see app/Http/Controllers/ApproveSamplePageController.php:19
* @route '/processes/requests/{request}/sample-approval'
*/
const ApproveSamplePageController = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApproveSamplePageController.url(args, options),
    method: 'post',
})

ApproveSamplePageController.definition = {
    methods: ["post"],
    url: '/processes/requests/{request}/sample-approval',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ApproveSamplePageController::__invoke
* @see app/Http/Controllers/ApproveSamplePageController.php:19
* @route '/processes/requests/{request}/sample-approval'
*/
ApproveSamplePageController.url = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ApproveSamplePageController.definition.url
            .replace('{request}', parsedArgs.request.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ApproveSamplePageController::__invoke
* @see app/Http/Controllers/ApproveSamplePageController.php:19
* @route '/processes/requests/{request}/sample-approval'
*/
ApproveSamplePageController.post = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApproveSamplePageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ApproveSamplePageController::__invoke
* @see app/Http/Controllers/ApproveSamplePageController.php:19
* @route '/processes/requests/{request}/sample-approval'
*/
const ApproveSamplePageControllerForm = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ApproveSamplePageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ApproveSamplePageController::__invoke
* @see app/Http/Controllers/ApproveSamplePageController.php:19
* @route '/processes/requests/{request}/sample-approval'
*/
ApproveSamplePageControllerForm.post = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ApproveSamplePageController.url(args, options),
    method: 'post',
})

ApproveSamplePageController.form = ApproveSamplePageControllerForm

export default ApproveSamplePageController