import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Publishing\PublishAgentFilesController::__invoke
* @route '/publications'
*/
const PublishAgentFilesController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PublishAgentFilesController.url(options),
    method: 'post',
})

PublishAgentFilesController.definition = {
    methods: ["post"],
    url: '/publications',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Publishing\PublishAgentFilesController::__invoke
* @route '/publications'
*/
PublishAgentFilesController.url = (options?: RouteQueryOptions) => {
    return PublishAgentFilesController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Publishing\PublishAgentFilesController::__invoke
* @route '/publications'
*/
PublishAgentFilesController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PublishAgentFilesController.url(options),
    method: 'post',
})

export default PublishAgentFilesController