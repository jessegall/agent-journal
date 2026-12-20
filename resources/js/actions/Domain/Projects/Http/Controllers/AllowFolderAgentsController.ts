import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\AllowFolderAgentsController::__invoke
* @route '/projects/link/agents'
*/
const AllowFolderAgentsController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AllowFolderAgentsController.url(options),
    method: 'post',
})

AllowFolderAgentsController.definition = {
    methods: ["post"],
    url: '/projects/link/agents',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\AllowFolderAgentsController::__invoke
* @route '/projects/link/agents'
*/
AllowFolderAgentsController.url = (options?: RouteQueryOptions) => {
    return AllowFolderAgentsController.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\AllowFolderAgentsController::__invoke
* @route '/projects/link/agents'
*/
AllowFolderAgentsController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AllowFolderAgentsController.url(options),
    method: 'post',
})

export default AllowFolderAgentsController