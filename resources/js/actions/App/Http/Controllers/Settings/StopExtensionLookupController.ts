import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\StopExtensionLookupController::__invoke
* @route '/settings/extensions/stop-look'
*/
const StopExtensionLookupController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StopExtensionLookupController.url(options),
    method: 'post',
})

StopExtensionLookupController.definition = {
    methods: ["post"],
    url: '/settings/extensions/stop-look',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\StopExtensionLookupController::__invoke
* @route '/settings/extensions/stop-look'
*/
StopExtensionLookupController.url = (options?: RouteQueryOptions) => {
    return StopExtensionLookupController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\StopExtensionLookupController::__invoke
* @route '/settings/extensions/stop-look'
*/
StopExtensionLookupController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StopExtensionLookupController.url(options),
    method: 'post',
})

export default StopExtensionLookupController