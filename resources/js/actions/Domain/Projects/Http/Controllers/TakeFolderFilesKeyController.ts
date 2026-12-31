import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\TakeFolderFilesKeyController::__invoke
* @route '/projects/link/files'
*/
const TakeFolderFilesKeyController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeFolderFilesKeyController.url(options),
    method: 'post',
})

TakeFolderFilesKeyController.definition = {
    methods: ["post"],
    url: '/projects/link/files',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\TakeFolderFilesKeyController::__invoke
* @route '/projects/link/files'
*/
TakeFolderFilesKeyController.url = (options?: RouteQueryOptions) => {
    return TakeFolderFilesKeyController.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\TakeFolderFilesKeyController::__invoke
* @route '/projects/link/files'
*/
TakeFolderFilesKeyController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeFolderFilesKeyController.url(options),
    method: 'post',
})

export default TakeFolderFilesKeyController