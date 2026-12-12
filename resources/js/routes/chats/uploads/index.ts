import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\DownloadChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/DownloadChatUploadController.php:19
* @route '/chats/{inbox}/uploads/{upload}'
*/
export const show = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/uploads/{upload}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\DownloadChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/DownloadChatUploadController.php:19
* @route '/chats/{inbox}/uploads/{upload}'
*/
show.url = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
            upload: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
        upload: args.upload,
    }

    return show.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{upload}', parsedArgs.upload.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\DownloadChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/DownloadChatUploadController.php:19
* @route '/chats/{inbox}/uploads/{upload}'
*/
show.get = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\DownloadChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/DownloadChatUploadController.php:19
* @route '/chats/{inbox}/uploads/{upload}'
*/
show.head = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\DownloadChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/DownloadChatUploadController.php:19
* @route '/chats/{inbox}/uploads/{upload}'
*/
const showForm = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\DownloadChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/DownloadChatUploadController.php:19
* @route '/chats/{inbox}/uploads/{upload}'
*/
showForm.get = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\DownloadChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/DownloadChatUploadController.php:19
* @route '/chats/{inbox}/uploads/{upload}'
*/
showForm.head = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \Domain\Chat\Http\Controllers\ShareChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/ShareChatUploadController.php:26
* @route '/chats/{inbox}/uploads/{upload}/share'
*/
export const share = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: share.url(args, options),
    method: 'post',
})

share.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/uploads/{upload}/share',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\ShareChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/ShareChatUploadController.php:26
* @route '/chats/{inbox}/uploads/{upload}/share'
*/
share.url = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
            upload: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
        upload: args.upload,
    }

    return share.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{upload}', parsedArgs.upload.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ShareChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/ShareChatUploadController.php:26
* @route '/chats/{inbox}/uploads/{upload}/share'
*/
share.post = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: share.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ShareChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/ShareChatUploadController.php:26
* @route '/chats/{inbox}/uploads/{upload}/share'
*/
const shareForm = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: share.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ShareChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/ShareChatUploadController.php:26
* @route '/chats/{inbox}/uploads/{upload}/share'
*/
shareForm.post = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: share.url(args, options),
    method: 'post',
})

share.form = shareForm

const uploads = {
    show: Object.assign(show, show),
    share: Object.assign(share, share),
}

export default uploads