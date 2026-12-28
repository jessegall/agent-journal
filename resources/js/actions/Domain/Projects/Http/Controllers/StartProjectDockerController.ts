import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\StartProjectDockerController::__invoke
* @route '/projects/docker'
*/
const StartProjectDockerController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartProjectDockerController.url(options),
    method: 'post',
})

StartProjectDockerController.definition = {
    methods: ["post"],
    url: '/projects/docker',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\StartProjectDockerController::__invoke
* @route '/projects/docker'
*/
StartProjectDockerController.url = (options?: RouteQueryOptions) => {
    return StartProjectDockerController.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\StartProjectDockerController::__invoke
* @route '/projects/docker'
*/
StartProjectDockerController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartProjectDockerController.url(options),
    method: 'post',
})

export default StartProjectDockerController