import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Core\Inboxes\Http\Controllers\FetchUploadController::__invoke
* @route '/uploads/fetch/{upload}'
*/
export const fetch = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: fetch.url(args, options),
    method: 'get',
})

fetch.definition = {
    methods: ["get","head"],
    url: '/uploads/fetch/{upload}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Core\Inboxes\Http\Controllers\FetchUploadController::__invoke
* @route '/uploads/fetch/{upload}'
*/
fetch.url = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { upload: args }
    }

    if (Array.isArray(args)) {
        args = {
            upload: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        upload: args.upload,
    }

    return fetch.definition.url
            .replace('{upload}', parsedArgs.upload.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Core\Inboxes\Http\Controllers\FetchUploadController::__invoke
* @route '/uploads/fetch/{upload}'
*/
fetch.get = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: fetch.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Core\Inboxes\Http\Controllers\FetchUploadController::__invoke
* @route '/uploads/fetch/{upload}'
*/
fetch.head = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: fetch.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Core\Inboxes\Http\Controllers\SendUploadController::__invoke
* @route '/uploads/send/{inbox}/{actor}'
*/
export const send = (args: { inbox: string | number, actor: string | number } | [inbox: string | number, actor: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send.url(args, options),
    method: 'post',
})

send.definition = {
    methods: ["post"],
    url: '/uploads/send/{inbox}/{actor}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Core\Inboxes\Http\Controllers\SendUploadController::__invoke
* @route '/uploads/send/{inbox}/{actor}'
*/
send.url = (args: { inbox: string | number, actor: string | number } | [inbox: string | number, actor: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
            actor: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
        actor: args.actor,
    }

    return send.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{actor}', parsedArgs.actor.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Core\Inboxes\Http\Controllers\SendUploadController::__invoke
* @route '/uploads/send/{inbox}/{actor}'
*/
send.post = (args: { inbox: string | number, actor: string | number } | [inbox: string | number, actor: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send.url(args, options),
    method: 'post',
})

const uploads = {
    fetch: Object.assign(fetch, fetch),
    send: Object.assign(send, send),
}

export default uploads