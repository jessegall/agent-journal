import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\StopFolderAgentsController::__invoke
* @route '/projects/link/agents/end'
*/
const StopFolderAgentsController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StopFolderAgentsController.url(options),
    method: 'post',
})

StopFolderAgentsController.definition = {
    methods: ["post"],
    url: '/projects/link/agents/end',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\StopFolderAgentsController::__invoke
* @route '/projects/link/agents/end'
*/
StopFolderAgentsController.url = (options?: RouteQueryOptions) => {
    return StopFolderAgentsController.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\StopFolderAgentsController::__invoke
* @route '/projects/link/agents/end'
*/
StopFolderAgentsController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StopFolderAgentsController.url(options),
    method: 'post',
})

export default StopFolderAgentsController