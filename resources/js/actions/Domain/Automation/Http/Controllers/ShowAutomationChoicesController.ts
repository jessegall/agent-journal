import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Automation\Http\Controllers\ShowAutomationChoicesController::__invoke
* @route '/automation-choices'
*/
const ShowAutomationChoicesController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowAutomationChoicesController.url(options),
    method: 'post',
})

ShowAutomationChoicesController.definition = {
    methods: ["post"],
    url: '/automation-choices',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Automation\Http\Controllers\ShowAutomationChoicesController::__invoke
* @route '/automation-choices'
*/
ShowAutomationChoicesController.url = (options?: RouteQueryOptions) => {
    return ShowAutomationChoicesController.definition.url + queryParams(options)
}

/**
* @see \Domain\Automation\Http\Controllers\ShowAutomationChoicesController::__invoke
* @route '/automation-choices'
*/
ShowAutomationChoicesController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowAutomationChoicesController.url(options),
    method: 'post',
})

export default ShowAutomationChoicesController