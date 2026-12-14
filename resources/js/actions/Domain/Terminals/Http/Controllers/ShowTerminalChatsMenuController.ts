import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalChatsMenuController::__invoke
* @route '/terminal/menus/v1/chats'
*/
const ShowTerminalChatsMenuController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowTerminalChatsMenuController.url(options),
    method: 'get',
})

ShowTerminalChatsMenuController.definition = {
    methods: ["get","head"],
    url: '/terminal/menus/v1/chats',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalChatsMenuController::__invoke
* @route '/terminal/menus/v1/chats'
*/
ShowTerminalChatsMenuController.url = (options?: RouteQueryOptions) => {
    return ShowTerminalChatsMenuController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalChatsMenuController::__invoke
* @route '/terminal/menus/v1/chats'
*/
ShowTerminalChatsMenuController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowTerminalChatsMenuController.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalChatsMenuController::__invoke
* @route '/terminal/menus/v1/chats'
*/
ShowTerminalChatsMenuController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowTerminalChatsMenuController.url(options),
    method: 'head',
})

export default ShowTerminalChatsMenuController