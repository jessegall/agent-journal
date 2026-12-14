import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ShowConnectionMenuController::__invoke
* @route '/terminal/menus/v1/connection'
*/
const ShowConnectionMenuController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowConnectionMenuController.url(options),
    method: 'get',
})

ShowConnectionMenuController.definition = {
    methods: ["get","head"],
    url: '/terminal/menus/v1/connection',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowConnectionMenuController::__invoke
* @route '/terminal/menus/v1/connection'
*/
ShowConnectionMenuController.url = (options?: RouteQueryOptions) => {
    return ShowConnectionMenuController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowConnectionMenuController::__invoke
* @route '/terminal/menus/v1/connection'
*/
ShowConnectionMenuController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowConnectionMenuController.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowConnectionMenuController::__invoke
* @route '/terminal/menus/v1/connection'
*/
ShowConnectionMenuController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowConnectionMenuController.url(options),
    method: 'head',
})

export default ShowConnectionMenuController