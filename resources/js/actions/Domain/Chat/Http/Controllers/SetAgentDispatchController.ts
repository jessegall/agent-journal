import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\SetAgentDispatchController::__invoke
* @see domain/Chat/src/Http/Controllers/SetAgentDispatchController.php:20
* @route '/chat/agents/dispatch'
*/
const SetAgentDispatchController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SetAgentDispatchController.url(options),
    method: 'post',
})

SetAgentDispatchController.definition = {
    methods: ["post"],
    url: '/chat/agents/dispatch',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\SetAgentDispatchController::__invoke
* @see domain/Chat/src/Http/Controllers/SetAgentDispatchController.php:20
* @route '/chat/agents/dispatch'
*/
SetAgentDispatchController.url = (options?: RouteQueryOptions) => {
    return SetAgentDispatchController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\SetAgentDispatchController::__invoke
* @see domain/Chat/src/Http/Controllers/SetAgentDispatchController.php:20
* @route '/chat/agents/dispatch'
*/
SetAgentDispatchController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SetAgentDispatchController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\SetAgentDispatchController::__invoke
* @see domain/Chat/src/Http/Controllers/SetAgentDispatchController.php:20
* @route '/chat/agents/dispatch'
*/
const SetAgentDispatchControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SetAgentDispatchController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\SetAgentDispatchController::__invoke
* @see domain/Chat/src/Http/Controllers/SetAgentDispatchController.php:20
* @route '/chat/agents/dispatch'
*/
SetAgentDispatchControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SetAgentDispatchController.url(options),
    method: 'post',
})

SetAgentDispatchController.form = SetAgentDispatchControllerForm

export default SetAgentDispatchController