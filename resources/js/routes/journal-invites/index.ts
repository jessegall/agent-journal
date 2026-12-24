import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\CreateJournalInviteController::__invoke
* @route '/journal-invites'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/journal-invites',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\CreateJournalInviteController::__invoke
* @route '/journal-invites'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\CreateJournalInviteController::__invoke
* @route '/journal-invites'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \Domain\JournalLinks\Http\Controllers\WithdrawJournalInviteController::__invoke
* @route '/journal-invites/{invite}/withdraw'
*/
export const withdraw = (args: { invite: string | number } | [invite: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: withdraw.url(args, options),
    method: 'post',
})

withdraw.definition = {
    methods: ["post"],
    url: '/journal-invites/{invite}/withdraw',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\WithdrawJournalInviteController::__invoke
* @route '/journal-invites/{invite}/withdraw'
*/
withdraw.url = (args: { invite: string | number } | [invite: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return withdraw.definition.url
            .replace('{invite}', parsedArgs.invite.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\WithdrawJournalInviteController::__invoke
* @route '/journal-invites/{invite}/withdraw'
*/
withdraw.post = (args: { invite: string | number } | [invite: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: withdraw.url(args, options),
    method: 'post',
})

/**
* @see \Domain\JournalLinks\Http\Controllers\ShowJournalInviteController::__invoke
* @route '/journal-invites/{code}'
*/
export const show = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/journal-invites/{code}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\ShowJournalInviteController::__invoke
* @route '/journal-invites/{code}'
*/
show.url = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return show.definition.url
            .replace('{code}', parsedArgs.code.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\ShowJournalInviteController::__invoke
* @route '/journal-invites/{code}'
*/
show.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\JournalLinks\Http\Controllers\ShowJournalInviteController::__invoke
* @route '/journal-invites/{code}'
*/
show.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\JournalLinks\Http\Controllers\AcceptJournalInviteController::__invoke
* @route '/journal-invites/accept'
*/
export const accept = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: accept.url(options),
    method: 'post',
})

accept.definition = {
    methods: ["post"],
    url: '/journal-invites/accept',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\AcceptJournalInviteController::__invoke
* @route '/journal-invites/accept'
*/
accept.url = (options?: RouteQueryOptions) => {
    return accept.definition.url + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\AcceptJournalInviteController::__invoke
* @route '/journal-invites/accept'
*/
accept.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: accept.url(options),
    method: 'post',
})

/**
* @see \Domain\JournalLinks\Http\Controllers\PreviewJournalInviteController::__invoke
* @route '/journal-invites/preview'
*/
export const preview = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: preview.url(options),
    method: 'post',
})

preview.definition = {
    methods: ["post"],
    url: '/journal-invites/preview',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\PreviewJournalInviteController::__invoke
* @route '/journal-invites/preview'
*/
preview.url = (options?: RouteQueryOptions) => {
    return preview.definition.url + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\PreviewJournalInviteController::__invoke
* @route '/journal-invites/preview'
*/
preview.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: preview.url(options),
    method: 'post',
})

const journalInvites = {
    store: Object.assign(store, store),
    withdraw: Object.assign(withdraw, withdraw),
    show: Object.assign(show, show),
    accept: Object.assign(accept, accept),
    preview: Object.assign(preview, preview),
}

export default journalInvites