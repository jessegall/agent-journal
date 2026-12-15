import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\LinkProjectFolderController::__invoke
* @route '/projects/link'
*/
const LinkProjectFolderController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: LinkProjectFolderController.url(options),
    method: 'post',
})

LinkProjectFolderController.definition = {
    methods: ["post"],
    url: '/projects/link',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\LinkProjectFolderController::__invoke
* @route '/projects/link'
*/
LinkProjectFolderController.url = (options?: RouteQueryOptions) => {
    return LinkProjectFolderController.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\LinkProjectFolderController::__invoke
* @route '/projects/link'
*/
LinkProjectFolderController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: LinkProjectFolderController.url(options),
    method: 'post',
})

export default LinkProjectFolderController