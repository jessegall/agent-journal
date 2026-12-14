import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\SignTerminalChatController::__invoke
* @route '/terminal/sessions/sign'
*/
const SignTerminalChatController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SignTerminalChatController.url(options),
    method: 'post',
})

SignTerminalChatController.definition = {
    methods: ["post"],
    url: '/terminal/sessions/sign',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\SignTerminalChatController::__invoke
* @route '/terminal/sessions/sign'
*/
SignTerminalChatController.url = (options?: RouteQueryOptions) => {
    return SignTerminalChatController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\SignTerminalChatController::__invoke
* @route '/terminal/sessions/sign'
*/
SignTerminalChatController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SignTerminalChatController.url(options),
    method: 'post',
})

export default SignTerminalChatController