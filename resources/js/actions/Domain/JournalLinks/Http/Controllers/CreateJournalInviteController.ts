import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\CreateJournalInviteController::__invoke
* @route '/journal-invites'
*/
const CreateJournalInviteController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateJournalInviteController.url(options),
    method: 'post',
})

CreateJournalInviteController.definition = {
    methods: ["post"],
    url: '/journal-invites',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\CreateJournalInviteController::__invoke
* @route '/journal-invites'
*/
CreateJournalInviteController.url = (options?: RouteQueryOptions) => {
    return CreateJournalInviteController.definition.url + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\CreateJournalInviteController::__invoke
* @route '/journal-invites'
*/
CreateJournalInviteController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateJournalInviteController.url(options),
    method: 'post',
})

export default CreateJournalInviteController