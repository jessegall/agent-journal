import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hooks\FileChangeAccessController::__invoke
* @route '/file-changes'
*/
const FileChangeAccessController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: FileChangeAccessController.url(options),
    method: 'get',
})

FileChangeAccessController.definition = {
    methods: ["get","head"],
    url: '/file-changes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hooks\FileChangeAccessController::__invoke
* @route '/file-changes'
*/
FileChangeAccessController.url = (options?: RouteQueryOptions) => {
    return FileChangeAccessController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\FileChangeAccessController::__invoke
* @route '/file-changes'
*/
FileChangeAccessController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: FileChangeAccessController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hooks\FileChangeAccessController::__invoke
* @route '/file-changes'
*/
FileChangeAccessController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: FileChangeAccessController.url(options),
    method: 'head',
})

export default FileChangeAccessController