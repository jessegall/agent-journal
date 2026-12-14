import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\EndTerminalChatController::__invoke
* @route '/terminal/sessions/end'
*/
const EndTerminalChatController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: EndTerminalChatController.url(options),
    method: 'post',
})

EndTerminalChatController.definition = {
    methods: ["post"],
    url: '/terminal/sessions/end',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\EndTerminalChatController::__invoke
* @route '/terminal/sessions/end'
*/
EndTerminalChatController.url = (options?: RouteQueryOptions) => {
    return EndTerminalChatController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\EndTerminalChatController::__invoke
* @route '/terminal/sessions/end'
*/
EndTerminalChatController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: EndTerminalChatController.url(options),
    method: 'post',
})

export default EndTerminalChatController