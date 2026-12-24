import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\PreviewJournalInviteController::__invoke
* @route '/journal-invites/preview'
*/
const PreviewJournalInviteController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PreviewJournalInviteController.url(options),
    method: 'post',
})

PreviewJournalInviteController.definition = {
    methods: ["post"],
    url: '/journal-invites/preview',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\PreviewJournalInviteController::__invoke
* @route '/journal-invites/preview'
*/
PreviewJournalInviteController.url = (options?: RouteQueryOptions) => {
    return PreviewJournalInviteController.definition.url + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\PreviewJournalInviteController::__invoke
* @route '/journal-invites/preview'
*/
PreviewJournalInviteController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PreviewJournalInviteController.url(options),
    method: 'post',
})

export default PreviewJournalInviteController