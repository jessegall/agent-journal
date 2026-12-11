import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\DownloadChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/DownloadChatUploadController.php:19
* @route '/chats/{inbox}/uploads/{upload}'
*/
const DownloadChatUploadController = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: DownloadChatUploadController.url(args, options),
    method: 'get',
})

DownloadChatUploadController.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/uploads/{upload}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\DownloadChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/DownloadChatUploadController.php:19
* @route '/chats/{inbox}/uploads/{upload}'
*/
DownloadChatUploadController.url = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions) => {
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

    return DownloadChatUploadController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{upload}', parsedArgs.upload.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\DownloadChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/DownloadChatUploadController.php:19
* @route '/chats/{inbox}/uploads/{upload}'
*/
DownloadChatUploadController.get = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: DownloadChatUploadController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\DownloadChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/DownloadChatUploadController.php:19
* @route '/chats/{inbox}/uploads/{upload}'
*/
DownloadChatUploadController.head = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: DownloadChatUploadController.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\DownloadChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/DownloadChatUploadController.php:19
* @route '/chats/{inbox}/uploads/{upload}'
*/
const DownloadChatUploadControllerForm = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: DownloadChatUploadController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\DownloadChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/DownloadChatUploadController.php:19
* @route '/chats/{inbox}/uploads/{upload}'
*/
DownloadChatUploadControllerForm.get = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: DownloadChatUploadController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\DownloadChatUploadController::__invoke
* @see domain/Chat/src/Http/Controllers/DownloadChatUploadController.php:19
* @route '/chats/{inbox}/uploads/{upload}'
*/
DownloadChatUploadControllerForm.head = (args: { inbox: string | number, upload: string | number } | [inbox: string | number, upload: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: DownloadChatUploadController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

DownloadChatUploadController.form = DownloadChatUploadControllerForm

export default DownloadChatUploadController