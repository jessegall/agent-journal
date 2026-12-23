import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../wayfinder'
/**
* @see \Domain\Automation\Http\Controllers\ShowNextTimesController::__invoke
* @route '/automation-times'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: show.url(options),
    method: 'post',
})

show.definition = {
    methods: ["post"],
    url: '/automation-times',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Automation\Http\Controllers\ShowNextTimesController::__invoke
* @route '/automation-times'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \Domain\Automation\Http\Controllers\ShowNextTimesController::__invoke
* @route '/automation-times'
*/
show.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: show.url(options),
    method: 'post',
})

const automation_times = {
    show: Object.assign(show, show),
}

export default automation_times