import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../wayfinder'
/**
* @see \Domain\Automation\Http\Controllers\ReadSentenceController::__invoke
* @route '/automation-sentences'
*/
export const show = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: show.url(options),
    method: 'post',
})

show.definition = {
    methods: ["post"],
    url: '/automation-sentences',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Automation\Http\Controllers\ReadSentenceController::__invoke
* @route '/automation-sentences'
*/
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \Domain\Automation\Http\Controllers\ReadSentenceController::__invoke
* @route '/automation-sentences'
*/
show.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: show.url(options),
    method: 'post',
})

const automation_sentences = {
    show: Object.assign(show, show),
}

export default automation_sentences