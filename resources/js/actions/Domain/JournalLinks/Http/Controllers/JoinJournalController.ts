import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\JoinJournalController::__invoke
* @route '/journal-links'
*/
const JoinJournalController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: JoinJournalController.url(options),
    method: 'post',
})

JoinJournalController.definition = {
    methods: ["post"],
    url: '/journal-links',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\JoinJournalController::__invoke
* @route '/journal-links'
*/
JoinJournalController.url = (options?: RouteQueryOptions) => {
    return JoinJournalController.definition.url + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\JoinJournalController::__invoke
* @route '/journal-links'
*/
JoinJournalController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: JoinJournalController.url(options),
    method: 'post',
})

export default JoinJournalController