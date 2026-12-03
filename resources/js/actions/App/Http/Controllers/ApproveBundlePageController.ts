import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ApproveBundlePageController::__invoke
* @see app/Http/Controllers/ApproveBundlePageController.php:19
* @route '/processes/bundles/approval'
*/
const ApproveBundlePageController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApproveBundlePageController.url(options),
    method: 'post',
})

ApproveBundlePageController.definition = {
    methods: ["post"],
    url: '/processes/bundles/approval',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ApproveBundlePageController::__invoke
* @see app/Http/Controllers/ApproveBundlePageController.php:19
* @route '/processes/bundles/approval'
*/
ApproveBundlePageController.url = (options?: RouteQueryOptions) => {
    return ApproveBundlePageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ApproveBundlePageController::__invoke
* @see app/Http/Controllers/ApproveBundlePageController.php:19
* @route '/processes/bundles/approval'
*/
ApproveBundlePageController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApproveBundlePageController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ApproveBundlePageController::__invoke
* @see app/Http/Controllers/ApproveBundlePageController.php:19
* @route '/processes/bundles/approval'
*/
const ApproveBundlePageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ApproveBundlePageController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ApproveBundlePageController::__invoke
* @see app/Http/Controllers/ApproveBundlePageController.php:19
* @route '/processes/bundles/approval'
*/
ApproveBundlePageControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ApproveBundlePageController.url(options),
    method: 'post',
})

ApproveBundlePageController.form = ApproveBundlePageControllerForm

export default ApproveBundlePageController