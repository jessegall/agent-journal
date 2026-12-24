import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\ApplyResourcesController::__invoke
* @route '/settings/resources/apply'
*/
const ApplyResourcesController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApplyResourcesController.url(options),
    method: 'post',
})

ApplyResourcesController.definition = {
    methods: ["post"],
    url: '/settings/resources/apply',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\ApplyResourcesController::__invoke
* @route '/settings/resources/apply'
*/
ApplyResourcesController.url = (options?: RouteQueryOptions) => {
    return ApplyResourcesController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\ApplyResourcesController::__invoke
* @route '/settings/resources/apply'
*/
ApplyResourcesController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApplyResourcesController.url(options),
    method: 'post',
})

export default ApplyResourcesController