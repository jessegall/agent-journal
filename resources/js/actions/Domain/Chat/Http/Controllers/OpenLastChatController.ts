import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\OpenLastChatController::__invoke
* @route '/last-chat'
*/
const OpenLastChatController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenLastChatController.url(options),
    method: 'get',
})

OpenLastChatController.definition = {
    methods: ["get","head"],
    url: '/last-chat',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\OpenLastChatController::__invoke
* @route '/last-chat'
*/
OpenLastChatController.url = (options?: RouteQueryOptions) => {
    return OpenLastChatController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\OpenLastChatController::__invoke
* @route '/last-chat'
*/
OpenLastChatController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenLastChatController.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\OpenLastChatController::__invoke
* @route '/last-chat'
*/
OpenLastChatController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: OpenLastChatController.url(options),
    method: 'head',
})

export default OpenLastChatController