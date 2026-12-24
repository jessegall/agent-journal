import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../wayfinder'
/**
* @see \Domain\Automation\Http\Controllers\ShowAutomationChoicesController::__invoke
* @route '/automation-choices'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: show.url(options),
    method: 'post',
})

show.definition = {
    methods: ["post"],
    url: '/automation-choices',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Automation\Http\Controllers\ShowAutomationChoicesController::__invoke
* @route '/automation-choices'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \Domain\Automation\Http\Controllers\ShowAutomationChoicesController::__invoke
* @route '/automation-choices'
*/
show.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: show.url(options),
    method: 'post',
})

const automation_choices = {
    show: Object.assign(show, show),
}

export default automation_choices