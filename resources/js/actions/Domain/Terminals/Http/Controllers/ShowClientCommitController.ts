import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ShowClientCommitController::__invoke
* @route '/terminal/client'
*/
const ShowClientCommitController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowClientCommitController.url(options),
    method: 'get',
})

ShowClientCommitController.definition = {
    methods: ["get","head"],
    url: '/terminal/client',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientCommitController::__invoke
* @route '/terminal/client'
*/
ShowClientCommitController.url = (options?: RouteQueryOptions) => {
    return ShowClientCommitController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientCommitController::__invoke
* @route '/terminal/client'
*/
ShowClientCommitController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowClientCommitController.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientCommitController::__invoke
* @route '/terminal/client'
*/
ShowClientCommitController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowClientCommitController.url(options),
    method: 'head',
})

export default ShowClientCommitController