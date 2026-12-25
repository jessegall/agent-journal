import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults, validateParameters } from './../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ReadServiceController::__invoke
* @route '/integrations/services/{source}/read/{integration?}'
*/
export const read = (args: { source: string | number, integration?: string | number } | [source: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: read.url(args, options),
    method: 'post',
})

read.definition = {
    methods: ["post"],
    url: '/integrations/services/{source}/read/{integration?}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ReadServiceController::__invoke
* @route '/integrations/services/{source}/read/{integration?}'
*/
read.url = (args: { source: string | number, integration?: string | number } | [source: string | number, integration: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            source: args[0],
            integration: args[1],
        }
    }

    args = applyUrlDefaults(args)

    validateParameters(args, [
        "integration",
    ])

    const parsedArgs = {
        source: args.source,
        integration: args.integration,
    }

    return read.definition.url
            .replace('{source}', parsedArgs.source.toString())
            .replace('{integration?}', parsedArgs.integration?.toString() ?? '')
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ReadServiceController::__invoke
* @route '/integrations/services/{source}/read/{integration?}'
*/
read.post = (args: { source: string | number, integration?: string | number } | [source: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: read.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ReadProposedServiceController::__invoke
* @route '/integrations/services/{draft}/read-proposed'
*/
export const readProposed = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: readProposed.url(args, options),
    method: 'post',
})

readProposed.definition = {
    methods: ["post"],
    url: '/integrations/services/{draft}/read-proposed',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ReadProposedServiceController::__invoke
* @route '/integrations/services/{draft}/read-proposed'
*/
readProposed.url = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { draft: args }
    }

    if (Array.isArray(args)) {
        args = {
            draft: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        draft: args.draft,
    }

    return readProposed.definition.url
            .replace('{draft}', parsedArgs.draft.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ReadProposedServiceController::__invoke
* @route '/integrations/services/{draft}/read-proposed'
*/
readProposed.post = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: readProposed.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\StoreServiceSignInController::__invoke
* @route '/integrations/services/{draft}/sign-in'
*/
export const signIn = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: signIn.url(args, options),
    method: 'post',
})

signIn.definition = {
    methods: ["post"],
    url: '/integrations/services/{draft}/sign-in',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\StoreServiceSignInController::__invoke
* @route '/integrations/services/{draft}/sign-in'
*/
signIn.url = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { draft: args }
    }

    if (Array.isArray(args)) {
        args = {
            draft: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        draft: args.draft,
    }

    return signIn.definition.url
            .replace('{draft}', parsedArgs.draft.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\StoreServiceSignInController::__invoke
* @route '/integrations/services/{draft}/sign-in'
*/
signIn.post = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: signIn.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\StartRemoteSignInController::__invoke
* @route '/integrations/services/{draft}/remote-sign-in'
*/
export const remoteSignIn = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: remoteSignIn.url(args, options),
    method: 'post',
})

remoteSignIn.definition = {
    methods: ["post"],
    url: '/integrations/services/{draft}/remote-sign-in',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\StartRemoteSignInController::__invoke
* @route '/integrations/services/{draft}/remote-sign-in'
*/
remoteSignIn.url = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { draft: args }
    }

    if (Array.isArray(args)) {
        args = {
            draft: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        draft: args.draft,
    }

    return remoteSignIn.definition.url
            .replace('{draft}', parsedArgs.draft.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\StartRemoteSignInController::__invoke
* @route '/integrations/services/{draft}/remote-sign-in'
*/
remoteSignIn.post = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: remoteSignIn.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\SaveServiceController::__invoke
* @route '/integrations/services/{draft}/save'
*/
export const save = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(args, options),
    method: 'post',
})

save.definition = {
    methods: ["post"],
    url: '/integrations/services/{draft}/save',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\SaveServiceController::__invoke
* @route '/integrations/services/{draft}/save'
*/
save.url = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { draft: args }
    }

    if (Array.isArray(args)) {
        args = {
            draft: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        draft: args.draft,
    }

    return save.definition.url
            .replace('{draft}', parsedArgs.draft.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\SaveServiceController::__invoke
* @route '/integrations/services/{draft}/save'
*/
save.post = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: save.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ApproveServiceController::__invoke
* @route '/integrations/services/{draft}/approve'
*/
export const approve = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approve.url(args, options),
    method: 'post',
})

approve.definition = {
    methods: ["post"],
    url: '/integrations/services/{draft}/approve',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ApproveServiceController::__invoke
* @route '/integrations/services/{draft}/approve'
*/
approve.url = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { draft: args }
    }

    if (Array.isArray(args)) {
        args = {
            draft: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        draft: args.draft,
    }

    return approve.definition.url
            .replace('{draft}', parsedArgs.draft.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ApproveServiceController::__invoke
* @route '/integrations/services/{draft}/approve'
*/
approve.post = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approve.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ApproveChangeController::__invoke
* @route '/integrations/services/{draft}/approve-change'
*/
export const approveChange = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approveChange.url(args, options),
    method: 'post',
})

approveChange.definition = {
    methods: ["post"],
    url: '/integrations/services/{draft}/approve-change',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ApproveChangeController::__invoke
* @route '/integrations/services/{draft}/approve-change'
*/
approveChange.url = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { draft: args }
    }

    if (Array.isArray(args)) {
        args = {
            draft: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        draft: args.draft,
    }

    return approveChange.definition.url
            .replace('{draft}', parsedArgs.draft.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ApproveChangeController::__invoke
* @route '/integrations/services/{draft}/approve-change'
*/
approveChange.post = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approveChange.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/built-in/{service}'
*/
export const show = (args: { service: string | number } | [service: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/integrations/built-in/{service}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/built-in/{service}'
*/
show.url = (args: { service: string | number } | [service: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { service: args }
    }

    if (Array.isArray(args)) {
        args = {
            service: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        service: args.service,
    }

    return show.definition.url
            .replace('{service}', parsedArgs.service.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/built-in/{service}'
*/
show.get = (args: { service: string | number } | [service: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/built-in/{service}'
*/
show.head = (args: { service: string | number } | [service: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const services = {
    read: Object.assign(read, read),
    readProposed: Object.assign(readProposed, readProposed),
    signIn: Object.assign(signIn, signIn),
    remoteSignIn: Object.assign(remoteSignIn, remoteSignIn),
    save: Object.assign(save, save),
    approve: Object.assign(approve, approve),
    approveChange: Object.assign(approveChange, approveChange),
    show: Object.assign(show, show),
}

export default services