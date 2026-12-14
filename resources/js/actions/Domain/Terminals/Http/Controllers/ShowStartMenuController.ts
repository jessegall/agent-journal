import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ShowStartMenuController::__invoke
* @route '/terminal/menus/start'
*/
const ShowStartMenuController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowStartMenuController.url(options),
    method: 'get',
})

ShowStartMenuController.definition = {
    methods: ["get","head"],
    url: '/terminal/menus/start',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowStartMenuController::__invoke
* @route '/terminal/menus/start'
*/
ShowStartMenuController.url = (options?: RouteQueryOptions) => {
    return ShowStartMenuController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowStartMenuController::__invoke
* @route '/terminal/menus/start'
*/
ShowStartMenuController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowStartMenuController.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowStartMenuController::__invoke
* @route '/terminal/menus/start'
*/
ShowStartMenuController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowStartMenuController.url(options),
    method: 'head',
})

export default ShowStartMenuController