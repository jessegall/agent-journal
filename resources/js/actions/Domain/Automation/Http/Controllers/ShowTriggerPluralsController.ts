import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Automation\Http\Controllers\ShowTriggerPluralsController::__invoke
* @route '/automation-trigger-plurals'
*/
const ShowTriggerPluralsController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowTriggerPluralsController.url(options),
    method: 'post',
})

ShowTriggerPluralsController.definition = {
    methods: ["post"],
    url: '/automation-trigger-plurals',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Automation\Http\Controllers\ShowTriggerPluralsController::__invoke
* @route '/automation-trigger-plurals'
*/
ShowTriggerPluralsController.url = (options?: RouteQueryOptions) => {
    return ShowTriggerPluralsController.definition.url + queryParams(options)
}

/**
* @see \Domain\Automation\Http\Controllers\ShowTriggerPluralsController::__invoke
* @route '/automation-trigger-plurals'
*/
ShowTriggerPluralsController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowTriggerPluralsController.url(options),
    method: 'post',
})

export default ShowTriggerPluralsController