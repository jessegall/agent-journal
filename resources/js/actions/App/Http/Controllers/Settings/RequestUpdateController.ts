import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\RequestUpdateController::__invoke
* @route '/settings/updates/request'
*/
const RequestUpdateController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestUpdateController.url(options),
    method: 'post',
})

RequestUpdateController.definition = {
    methods: ["post"],
    url: '/settings/updates/request',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\RequestUpdateController::__invoke
* @route '/settings/updates/request'
*/
RequestUpdateController.url = (options?: RouteQueryOptions) => {
    return RequestUpdateController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\RequestUpdateController::__invoke
* @route '/settings/updates/request'
*/
RequestUpdateController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestUpdateController.url(options),
    method: 'post',
})

export default RequestUpdateController