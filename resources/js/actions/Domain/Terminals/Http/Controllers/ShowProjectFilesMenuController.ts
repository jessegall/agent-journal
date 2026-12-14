import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ShowProjectFilesMenuController::__invoke
* @route '/terminal/menus/v1/project-files'
*/
const ShowProjectFilesMenuController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowProjectFilesMenuController.url(options),
    method: 'get',
})

ShowProjectFilesMenuController.definition = {
    methods: ["get","head"],
    url: '/terminal/menus/v1/project-files',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowProjectFilesMenuController::__invoke
* @route '/terminal/menus/v1/project-files'
*/
ShowProjectFilesMenuController.url = (options?: RouteQueryOptions) => {
    return ShowProjectFilesMenuController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowProjectFilesMenuController::__invoke
* @route '/terminal/menus/v1/project-files'
*/
ShowProjectFilesMenuController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowProjectFilesMenuController.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowProjectFilesMenuController::__invoke
* @route '/terminal/menus/v1/project-files'
*/
ShowProjectFilesMenuController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowProjectFilesMenuController.url(options),
    method: 'head',
})

export default ShowProjectFilesMenuController