import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\TakeWaitingAgentsController::__invoke
* @route '/hooks/journal/terminal-subagents'
*/
const TakeWaitingAgentsController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeWaitingAgentsController.url(options),
    method: 'post',
})

TakeWaitingAgentsController.definition = {
    methods: ["post"],
    url: '/hooks/journal/terminal-subagents',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\TakeWaitingAgentsController::__invoke
* @route '/hooks/journal/terminal-subagents'
*/
TakeWaitingAgentsController.url = (options?: RouteQueryOptions) => {
    return TakeWaitingAgentsController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\TakeWaitingAgentsController::__invoke
* @route '/hooks/journal/terminal-subagents'
*/
TakeWaitingAgentsController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeWaitingAgentsController.url(options),
    method: 'post',
})

export default TakeWaitingAgentsController