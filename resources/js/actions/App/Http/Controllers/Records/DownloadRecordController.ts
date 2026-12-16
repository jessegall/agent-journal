import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Records\DownloadRecordController::__invoke
* @route '/records/{type}/{id}/download'
*/
const DownloadRecordController = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: DownloadRecordController.url(args, options),
    method: 'get',
})

DownloadRecordController.definition = {
    methods: ["get","head"],
    url: '/records/{type}/{id}/download',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Records\DownloadRecordController::__invoke
* @route '/records/{type}/{id}/download'
*/
DownloadRecordController.url = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions) => {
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

    return DownloadRecordController.definition.url
            .replace('{type}', parsedArgs.type.toString())
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Records\DownloadRecordController::__invoke
* @route '/records/{type}/{id}/download'
*/
DownloadRecordController.get = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: DownloadRecordController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Records\DownloadRecordController::__invoke
* @route '/records/{type}/{id}/download'
*/
DownloadRecordController.head = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: DownloadRecordController.url(args, options),
    method: 'head',
})

export default DownloadRecordController