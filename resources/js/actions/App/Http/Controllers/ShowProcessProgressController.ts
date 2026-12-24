import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ShowProcessProgressController::__invoke
* @route '/processes/progress'
*/
const ShowProcessProgressController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowProcessProgressController.url(options),
    method: 'get',
})

ShowProcessProgressController.definition = {
    methods: ["get","head"],
    url: '/processes/progress',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ShowProcessProgressController::__invoke
* @route '/processes/progress'
*/
ShowProcessProgressController.url = (options?: RouteQueryOptions) => {
    return ShowProcessProgressController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ShowProcessProgressController::__invoke
* @route '/processes/progress'
*/
ShowProcessProgressController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowProcessProgressController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ShowProcessProgressController::__invoke
* @route '/processes/progress'
*/
ShowProcessProgressController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowProcessProgressController.url(options),
    method: 'head',
})

export default ShowProcessProgressController