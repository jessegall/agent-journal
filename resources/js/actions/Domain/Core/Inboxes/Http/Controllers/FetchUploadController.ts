import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../../wayfinder'
/**
* @see \Domain\Core\Inboxes\Http\Controllers\FetchUploadController::__invoke
* @route '/uploads/fetch/{upload}'
*/
const FetchUploadController = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: FetchUploadController.url(args, options),
    method: 'get',
})

FetchUploadController.definition = {
    methods: ["get","head"],
    url: '/uploads/fetch/{upload}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Core\Inboxes\Http\Controllers\FetchUploadController::__invoke
* @route '/uploads/fetch/{upload}'
*/
FetchUploadController.url = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return FetchUploadController.definition.url
            .replace('{upload}', parsedArgs.upload.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Core\Inboxes\Http\Controllers\FetchUploadController::__invoke
* @route '/uploads/fetch/{upload}'
*/
FetchUploadController.get = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: FetchUploadController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Core\Inboxes\Http\Controllers\FetchUploadController::__invoke
* @route '/uploads/fetch/{upload}'
*/
FetchUploadController.head = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: FetchUploadController.url(args, options),
    method: 'head',
})

export default FetchUploadController