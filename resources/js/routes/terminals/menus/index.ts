import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ShowStartMenuController::__invoke
* @route '/terminal/menus/start'
*/
export const start = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: start.url(options),
    method: 'get',
})

start.definition = {
    methods: ["get","head"],
    url: '/terminal/menus/start',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowStartMenuController::__invoke
* @route '/terminal/menus/start'
*/
start.url = (options?: RouteQueryOptions) => {
    return start.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowStartMenuController::__invoke
* @route '/terminal/menus/start'
*/
start.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: start.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowStartMenuController::__invoke
* @route '/terminal/menus/start'
*/
start.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: start.url(options),
    method: 'head',
})

const menus = {
    start: Object.assign(start, start),
}

export default menus