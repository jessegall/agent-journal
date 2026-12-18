import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\RequestUninstallController::__invoke
* @route '/settings/uninstall'
*/
const RequestUninstallController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestUninstallController.url(options),
    method: 'post',
})

RequestUninstallController.definition = {
    methods: ["post"],
    url: '/settings/uninstall',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\RequestUninstallController::__invoke
* @route '/settings/uninstall'
*/
RequestUninstallController.url = (options?: RouteQueryOptions) => {
    return RequestUninstallController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\RequestUninstallController::__invoke
* @route '/settings/uninstall'
*/
RequestUninstallController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestUninstallController.url(options),
    method: 'post',
})

export default RequestUninstallController