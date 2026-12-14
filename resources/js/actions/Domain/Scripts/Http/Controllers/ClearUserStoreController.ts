import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\ClearUserStoreController::__invoke
* @route '/settings/store/clear'
*/
const ClearUserStoreController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ClearUserStoreController.url(options),
    method: 'post',
})

ClearUserStoreController.definition = {
    methods: ["post"],
    url: '/settings/store/clear',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\ClearUserStoreController::__invoke
* @route '/settings/store/clear'
*/
ClearUserStoreController.url = (options?: RouteQueryOptions) => {
    return ClearUserStoreController.definition.url + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\ClearUserStoreController::__invoke
* @route '/settings/store/clear'
*/
ClearUserStoreController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ClearUserStoreController.url(options),
    method: 'post',
})

export default ClearUserStoreController