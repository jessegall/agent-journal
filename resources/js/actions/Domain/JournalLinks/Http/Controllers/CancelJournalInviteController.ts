import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\CancelJournalInviteController::__invoke
* @route '/journal-invites/{invite}/withdraw'
*/
const CancelJournalInviteController = (args: { invite: string | number } | [invite: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelJournalInviteController.url(args, options),
    method: 'post',
})

CancelJournalInviteController.definition = {
    methods: ["post"],
    url: '/journal-invites/{invite}/withdraw',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\CancelJournalInviteController::__invoke
* @route '/journal-invites/{invite}/withdraw'
*/
CancelJournalInviteController.url = (args: { invite: string | number } | [invite: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { invite: args }
    }

    if (Array.isArray(args)) {
        args = {
            invite: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        invite: args.invite,
    }

    return CancelJournalInviteController.definition.url
            .replace('{invite}', parsedArgs.invite.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\CancelJournalInviteController::__invoke
* @route '/journal-invites/{invite}/withdraw'
*/
CancelJournalInviteController.post = (args: { invite: string | number } | [invite: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelJournalInviteController.url(args, options),
    method: 'post',
})

export default CancelJournalInviteController