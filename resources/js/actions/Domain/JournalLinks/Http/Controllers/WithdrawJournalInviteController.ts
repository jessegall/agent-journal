import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\WithdrawJournalInviteController::__invoke
* @route '/journal-invites/{invite}/withdraw'
*/
const WithdrawJournalInviteController = (args: { invite: string | number } | [invite: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: WithdrawJournalInviteController.url(args, options),
    method: 'post',
})

WithdrawJournalInviteController.definition = {
    methods: ["post"],
    url: '/journal-invites/{invite}/withdraw',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\WithdrawJournalInviteController::__invoke
* @route '/journal-invites/{invite}/withdraw'
*/
WithdrawJournalInviteController.url = (args: { invite: string | number } | [invite: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return WithdrawJournalInviteController.definition.url
            .replace('{invite}', parsedArgs.invite.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\WithdrawJournalInviteController::__invoke
* @route '/journal-invites/{invite}/withdraw'
*/
WithdrawJournalInviteController.post = (args: { invite: string | number } | [invite: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: WithdrawJournalInviteController.url(args, options),
    method: 'post',
})

export default WithdrawJournalInviteController