import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\DeleteChatUploadController::__invoke
* @route '/chats/{inbox}/uploads/{upload}/delete'
*/
const DeleteChatUploadController = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteChatUploadController.url(args, options),
    method: 'post',
})

DeleteChatUploadController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/uploads/{upload}/delete',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\DeleteChatUploadController::__invoke
* @route '/chats/{inbox}/uploads/{upload}/delete'
*/
DeleteChatUploadController.url = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions) => {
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

    return DeleteChatUploadController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{upload}', parsedArgs.upload.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\DeleteChatUploadController::__invoke
* @route '/chats/{inbox}/uploads/{upload}/delete'
*/
DeleteChatUploadController.post = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteChatUploadController.url(args, options),
    method: 'post',
})

export default DeleteChatUploadController