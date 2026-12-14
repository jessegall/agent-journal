import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ShowSettingsMenuController::__invoke
* @route '/terminal/menus/v1/settings'
*/
const ShowSettingsMenuController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowSettingsMenuController.url(options),
    method: 'get',
})

ShowSettingsMenuController.definition = {
    methods: ["get","head"],
    url: '/terminal/menus/v1/settings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowSettingsMenuController::__invoke
* @route '/terminal/menus/v1/settings'
*/
ShowSettingsMenuController.url = (options?: RouteQueryOptions) => {
    return ShowSettingsMenuController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowSettingsMenuController::__invoke
* @route '/terminal/menus/v1/settings'
*/
ShowSettingsMenuController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowSettingsMenuController.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowSettingsMenuController::__invoke
* @route '/terminal/menus/v1/settings'
*/
ShowSettingsMenuController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowSettingsMenuController.url(options),
    method: 'head',
})

export default ShowSettingsMenuController