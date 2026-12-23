import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Automation\Http\Controllers\ShowNextTimesController::__invoke
* @route '/automation-times'
*/
const ShowNextTimesController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowNextTimesController.url(options),
    method: 'post',
})

ShowNextTimesController.definition = {
    methods: ["post"],
    url: '/automation-times',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Automation\Http\Controllers\ShowNextTimesController::__invoke
* @route '/automation-times'
*/
ShowNextTimesController.url = (options?: RouteQueryOptions) => {
    return ShowNextTimesController.definition.url + queryParams(options)
}

/**
* @see \Domain\Automation\Http\Controllers\ShowNextTimesController::__invoke
* @route '/automation-times'
*/
ShowNextTimesController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowNextTimesController.url(options),
    method: 'post',
})

export default ShowNextTimesController