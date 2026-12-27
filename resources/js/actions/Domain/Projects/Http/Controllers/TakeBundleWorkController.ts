import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\TakeBundleWorkController::__invoke
* @route '/projects/bundles/work'
*/
const TakeBundleWorkController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TakeBundleWorkController.url(options),
    method: 'get',
})

TakeBundleWorkController.definition = {
    methods: ["get","head"],
    url: '/projects/bundles/work',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Projects\Http\Controllers\TakeBundleWorkController::__invoke
* @route '/projects/bundles/work'
*/
TakeBundleWorkController.url = (options?: RouteQueryOptions) => {
    return TakeBundleWorkController.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\TakeBundleWorkController::__invoke
* @route '/projects/bundles/work'
*/
TakeBundleWorkController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TakeBundleWorkController.url(options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Controllers\TakeBundleWorkController::__invoke
* @route '/projects/bundles/work'
*/
TakeBundleWorkController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: TakeBundleWorkController.url(options),
    method: 'head',
})

export default TakeBundleWorkController