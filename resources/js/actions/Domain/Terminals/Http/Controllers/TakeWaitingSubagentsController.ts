import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\TakeWaitingSubagentsController::__invoke
* @route '/hooks/journal/terminal-subagents'
*/
const TakeWaitingSubagentsController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeWaitingSubagentsController.url(options),
    method: 'post',
})

TakeWaitingSubagentsController.definition = {
    methods: ["post"],
    url: '/hooks/journal/terminal-subagents',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\TakeWaitingSubagentsController::__invoke
* @route '/hooks/journal/terminal-subagents'
*/
TakeWaitingSubagentsController.url = (options?: RouteQueryOptions) => {
    return TakeWaitingSubagentsController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\TakeWaitingSubagentsController::__invoke
* @route '/hooks/journal/terminal-subagents'
*/
TakeWaitingSubagentsController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeWaitingSubagentsController.url(options),
    method: 'post',
})

export default TakeWaitingSubagentsController