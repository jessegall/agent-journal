import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\ShareChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/ShareChatUploadController.php:26
* @route '/chats/{inbox}/uploads/{upload}/share'
*/
const ShareChatUploadController = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShareChatUploadController.url(args, options),
    method: 'post',
})

ShareChatUploadController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/uploads/{upload}/share',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\ShareChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/ShareChatUploadController.php:26
* @route '/chats/{inbox}/uploads/{upload}/share'
*/
ShareChatUploadController.url = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions) => {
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

    return ShareChatUploadController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{upload}', parsedArgs.upload.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ShareChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/ShareChatUploadController.php:26
* @route '/chats/{inbox}/uploads/{upload}/share'
*/
ShareChatUploadController.post = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShareChatUploadController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ShareChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/ShareChatUploadController.php:26
* @route '/chats/{inbox}/uploads/{upload}/share'
*/
const ShareChatUploadControllerForm = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ShareChatUploadController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ShareChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/ShareChatUploadController.php:26
* @route '/chats/{inbox}/uploads/{upload}/share'
*/
ShareChatUploadControllerForm.post = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ShareChatUploadController.url(args, options),
    method: 'post',
})

ShareChatUploadController.form = ShareChatUploadControllerForm

export default ShareChatUploadController