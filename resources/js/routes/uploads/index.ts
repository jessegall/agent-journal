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

const uploads = {
    fetch: Object.assign(fetch, fetch),
}

export default uploads