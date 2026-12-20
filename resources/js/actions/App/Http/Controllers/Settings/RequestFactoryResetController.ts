import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\RequestFactoryResetController::__invoke
* @route '/settings/factory-reset'
*/
const RequestFactoryResetController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestFactoryResetController.url(options),
    method: 'post',
})

RequestFactoryResetController.definition = {
    methods: ["post"],
    url: '/settings/factory-reset',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\RequestFactoryResetController::__invoke
* @route '/settings/factory-reset'
*/
RequestFactoryResetController.url = (options?: RouteQueryOptions) => {
    return RequestFactoryResetController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\RequestFactoryResetController::__invoke
* @route '/settings/factory-reset'
*/
RequestFactoryResetController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestFactoryResetController.url(options),
    method: 'post',
})

export default RequestFactoryResetController