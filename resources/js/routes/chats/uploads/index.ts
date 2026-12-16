import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\DownloadChatUploadController::__invoke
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
* @route '/chats/{inbox}/uploads/{upload}'
*/
show.get = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\DownloadChatUploadController::__invoke
* @route '/chats/{inbox}/uploads/{upload}'
*/
show.head = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ShareChatUploadController::__invoke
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
* @route '/chats/{inbox}/uploads/{upload}/share'
*/
share.post = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: share.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\DeleteChatUploadController::__invoke
* @route '/chats/{inbox}/uploads/{upload}/delete'
*/
export const deleteMethod = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deleteMethod.url(args, options),
    method: 'post',
})

deleteMethod.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/uploads/{upload}/delete',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\DeleteChatUploadController::__invoke
* @route '/chats/{inbox}/uploads/{upload}/delete'
*/
deleteMethod.url = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions) => {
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

    return deleteMethod.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{upload}', parsedArgs.upload.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\DeleteChatUploadController::__invoke
* @route '/chats/{inbox}/uploads/{upload}/delete'
*/
deleteMethod.post = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deleteMethod.url(args, options),
    method: 'post',
})

const uploads = {
    show: Object.assign(show, show),
    share: Object.assign(share, share),
    delete: Object.assign(deleteMethod, deleteMethod),
}

export default uploads