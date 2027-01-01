import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
import share8fb4b4 from './share'
/**
* @see \App\Http\Controllers\Records\DownloadRecordController::__invoke
* @route '/records/{type}/{id}/download'
*/
export const download = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: download.url(args, options),
    method: 'get',
})

download.definition = {
    methods: ["get","head"],
    url: '/records/{type}/{id}/download',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Records\DownloadRecordController::__invoke
* @route '/records/{type}/{id}/download'
*/
download.url = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            type: args[0],
            id: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        type: args.type,
        id: args.id,
    }

    return download.definition.url
            .replace('{type}', parsedArgs.type.toString())
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Records\DownloadRecordController::__invoke
* @route '/records/{type}/{id}/download'
*/
download.get = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: download.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Records\DownloadRecordController::__invoke
* @route '/records/{type}/{id}/download'
*/
download.head = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: download.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Records\ReturnToShareController::__invoke
* @route '/records/{type}/{id}/share-return'
*/
export const shareReturn = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: shareReturn.url(args, options),
    method: 'get',
})

shareReturn.definition = {
    methods: ["get","head"],
    url: '/records/{type}/{id}/share-return',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Records\ReturnToShareController::__invoke
* @route '/records/{type}/{id}/share-return'
*/
shareReturn.url = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            type: args[0],
            id: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        type: args.type,
        id: args.id,
    }

    return shareReturn.definition.url
            .replace('{type}', parsedArgs.type.toString())
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Records\ReturnToShareController::__invoke
* @route '/records/{type}/{id}/share-return'
*/
shareReturn.get = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: shareReturn.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Records\ReturnToShareController::__invoke
* @route '/records/{type}/{id}/share-return'
*/
shareReturn.head = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: shareReturn.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Records\OpenShareRecordController::__invoke
* @route '/share'
*/
export const share = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: share.url(options),
    method: 'post',
})

share.definition = {
    methods: ["post"],
    url: '/share',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Records\OpenShareRecordController::__invoke
* @route '/share'
*/
share.url = (options?: RouteQueryOptions) => {
    return share.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Records\OpenShareRecordController::__invoke
* @route '/share'
*/
share.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: share.url(options),
    method: 'post',
})

const records = {
    download: Object.assign(download, download),
    shareReturn: Object.assign(shareReturn, shareReturn),
    share: Object.assign(share, share8fb4b4),
}

export default records