import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\PreviewJournalController::__invoke
* @route '/journal-links/preview'
*/
const PreviewJournalController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PreviewJournalController.url(options),
    method: 'post',
})

PreviewJournalController.definition = {
    methods: ["post"],
    url: '/journal-links/preview',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\PreviewJournalController::__invoke
* @route '/journal-links/preview'
*/
PreviewJournalController.url = (options?: RouteQueryOptions) => {
    return PreviewJournalController.definition.url + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\PreviewJournalController::__invoke
* @route '/journal-links/preview'
*/
PreviewJournalController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PreviewJournalController.url(options),
    method: 'post',
})

export default PreviewJournalController