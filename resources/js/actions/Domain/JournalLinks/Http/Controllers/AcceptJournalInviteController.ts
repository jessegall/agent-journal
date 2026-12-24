import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\AcceptJournalInviteController::__invoke
* @route '/journal-invites/accept'
*/
const AcceptJournalInviteController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AcceptJournalInviteController.url(options),
    method: 'post',
})

AcceptJournalInviteController.definition = {
    methods: ["post"],
    url: '/journal-invites/accept',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\AcceptJournalInviteController::__invoke
* @route '/journal-invites/accept'
*/
AcceptJournalInviteController.url = (options?: RouteQueryOptions) => {
    return AcceptJournalInviteController.definition.url + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\AcceptJournalInviteController::__invoke
* @route '/journal-invites/accept'
*/
AcceptJournalInviteController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AcceptJournalInviteController.url(options),
    method: 'post',
})

export default AcceptJournalInviteController