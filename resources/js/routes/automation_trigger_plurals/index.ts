import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../wayfinder'
/**
* @see \Domain\Automation\Http\Controllers\ShowTriggerPluralsController::__invoke
* @route '/automation-trigger-plurals'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: show.url(options),
    method: 'post',
})

show.definition = {
    methods: ["post"],
    url: '/automation-trigger-plurals',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Automation\Http\Controllers\ShowTriggerPluralsController::__invoke
* @route '/automation-trigger-plurals'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \Domain\Automation\Http\Controllers\ShowTriggerPluralsController::__invoke
* @route '/automation-trigger-plurals'
*/
show.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: show.url(options),
    method: 'post',
})

const automation_trigger_plurals = {
    show: Object.assign(show, show),
}

export default automation_trigger_plurals