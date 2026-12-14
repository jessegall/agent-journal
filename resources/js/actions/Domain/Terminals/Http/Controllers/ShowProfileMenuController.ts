import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ShowProfileMenuController::__invoke
* @route '/terminal/menus/v1/profiles'
*/
const ShowProfileMenuController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowProfileMenuController.url(options),
    method: 'get',
})

ShowProfileMenuController.definition = {
    methods: ["get","head"],
    url: '/terminal/menus/v1/profiles',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowProfileMenuController::__invoke
* @route '/terminal/menus/v1/profiles'
*/
ShowProfileMenuController.url = (options?: RouteQueryOptions) => {
    return ShowProfileMenuController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowProfileMenuController::__invoke
* @route '/terminal/menus/v1/profiles'
*/
ShowProfileMenuController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowProfileMenuController.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowProfileMenuController::__invoke
* @route '/terminal/menus/v1/profiles'
*/
ShowProfileMenuController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowProfileMenuController.url(options),
    method: 'head',
})

export default ShowProfileMenuController