import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Machines\Http\Controllers\ShowServiceStateController::__invoke
* @route '/machines/service/state'
*/
const ShowServiceStateController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowServiceStateController.url(options),
    method: 'get',
})

ShowServiceStateController.definition = {
    methods: ["get","head"],
    url: '/machines/service/state',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Machines\Http\Controllers\ShowServiceStateController::__invoke
* @route '/machines/service/state'
*/
ShowServiceStateController.url = (options?: RouteQueryOptions) => {
    return ShowServiceStateController.definition.url + queryParams(options)
}

/**
* @see \Domain\Machines\Http\Controllers\ShowServiceStateController::__invoke
* @route '/machines/service/state'
*/
ShowServiceStateController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowServiceStateController.url(options),
    method: 'get',
})

/**
* @see \Domain\Machines\Http\Controllers\ShowServiceStateController::__invoke
* @route '/machines/service/state'
*/
ShowServiceStateController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowServiceStateController.url(options),
    method: 'head',
})

export default ShowServiceStateController