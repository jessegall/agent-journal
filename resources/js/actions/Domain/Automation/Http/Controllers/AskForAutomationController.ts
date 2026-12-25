import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Automation\Http\Controllers\AskForAutomationController::__invoke
* @route '/automation-wishes'
*/
const AskForAutomationController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AskForAutomationController.url(options),
    method: 'post',
})

AskForAutomationController.definition = {
    methods: ["post"],
    url: '/automation-wishes',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Automation\Http\Controllers\AskForAutomationController::__invoke
* @route '/automation-wishes'
*/
AskForAutomationController.url = (options?: RouteQueryOptions) => {
    return AskForAutomationController.definition.url + queryParams(options)
}

/**
* @see \Domain\Automation\Http\Controllers\AskForAutomationController::__invoke
* @route '/automation-wishes'
*/
AskForAutomationController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AskForAutomationController.url(options),
    method: 'post',
})

export default AskForAutomationController