import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Automation\Http\Controllers\ReadSentenceController::__invoke
* @route '/automation-sentences'
*/
const ReadSentenceController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReadSentenceController.url(options),
    method: 'post',
})

ReadSentenceController.definition = {
    methods: ["post"],
    url: '/automation-sentences',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Automation\Http\Controllers\ReadSentenceController::__invoke
* @route '/automation-sentences'
*/
ReadSentenceController.url = (options?: RouteQueryOptions) => {
    return ReadSentenceController.definition.url + queryParams(options)
}

/**
* @see \Domain\Automation\Http\Controllers\ReadSentenceController::__invoke
* @route '/automation-sentences'
*/
ReadSentenceController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReadSentenceController.url(options),
    method: 'post',
})

export default ReadSentenceController