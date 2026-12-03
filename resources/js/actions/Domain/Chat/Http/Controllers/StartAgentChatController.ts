import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\StartAgentChatController::__invoke
* @see domain/Chat/src/Http/Controllers/StartAgentChatController.php:21
* @route '/chat/agents'
*/
const StartAgentChatController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartAgentChatController.url(options),
    method: 'post',
})

StartAgentChatController.definition = {
    methods: ["post"],
    url: '/chat/agents',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\StartAgentChatController::__invoke
* @see domain/Chat/src/Http/Controllers/StartAgentChatController.php:21
* @route '/chat/agents'
*/
StartAgentChatController.url = (options?: RouteQueryOptions) => {
    return StartAgentChatController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\StartAgentChatController::__invoke
* @see domain/Chat/src/Http/Controllers/StartAgentChatController.php:21
* @route '/chat/agents'
*/
StartAgentChatController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartAgentChatController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\StartAgentChatController::__invoke
* @see domain/Chat/src/Http/Controllers/StartAgentChatController.php:21
* @route '/chat/agents'
*/
const StartAgentChatControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartAgentChatController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\StartAgentChatController::__invoke
* @see domain/Chat/src/Http/Controllers/StartAgentChatController.php:21
* @route '/chat/agents'
*/
StartAgentChatControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartAgentChatController.url(options),
    method: 'post',
})

StartAgentChatController.form = StartAgentChatControllerForm

export default StartAgentChatController