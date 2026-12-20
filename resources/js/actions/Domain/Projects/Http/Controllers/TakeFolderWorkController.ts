import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\TakeFolderWorkController::__invoke
* @route '/folder-work/next'
*/
const TakeFolderWorkController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeFolderWorkController.url(options),
    method: 'post',
})

TakeFolderWorkController.definition = {
    methods: ["post"],
    url: '/folder-work/next',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\TakeFolderWorkController::__invoke
* @route '/folder-work/next'
*/
TakeFolderWorkController.url = (options?: RouteQueryOptions) => {
    return TakeFolderWorkController.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\TakeFolderWorkController::__invoke
* @route '/folder-work/next'
*/
TakeFolderWorkController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeFolderWorkController.url(options),
    method: 'post',
})

export default TakeFolderWorkController