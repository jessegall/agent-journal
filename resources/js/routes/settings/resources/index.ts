import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\ApplyResourcesController::__invoke
* @route '/settings/resources/apply'
*/
export const apply = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: apply.url(options),
    method: 'post',
})

apply.definition = {
    methods: ["post"],
    url: '/settings/resources/apply',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\ApplyResourcesController::__invoke
* @route '/settings/resources/apply'
*/
apply.url = (options?: RouteQueryOptions) => {
    return apply.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\ApplyResourcesController::__invoke
* @route '/settings/resources/apply'
*/
apply.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: apply.url(options),
    method: 'post',
})

