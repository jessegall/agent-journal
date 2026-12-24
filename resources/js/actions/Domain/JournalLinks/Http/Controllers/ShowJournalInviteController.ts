import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\ShowJournalInviteController::__invoke
* @route '/journal-invites/{code}'
*/
const ShowJournalInviteController = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowJournalInviteController.url(args, options),
    method: 'get',
})

ShowJournalInviteController.definition = {
    methods: ["get","head"],
    url: '/journal-invites/{code}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\ShowJournalInviteController::__invoke
* @route '/journal-invites/{code}'
*/
ShowJournalInviteController.url = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { code: args }
    }

    if (Array.isArray(args)) {
        args = {
            code: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        code: args.code,
    }

    return ShowJournalInviteController.definition.url
            .replace('{code}', parsedArgs.code.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\ShowJournalInviteController::__invoke
* @route '/journal-invites/{code}'
*/
ShowJournalInviteController.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowJournalInviteController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\JournalLinks\Http\Controllers\ShowJournalInviteController::__invoke
* @route '/journal-invites/{code}'
*/
ShowJournalInviteController.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowJournalInviteController.url(args, options),
    method: 'head',
})

export default ShowJournalInviteController