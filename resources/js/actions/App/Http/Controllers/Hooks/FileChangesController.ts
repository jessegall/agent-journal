import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hooks\FileChangesController::__invoke
* @see app/Http/Controllers/Hooks/FileChangesController.php:24
* @route '/file-changes'
*/
const FileChangesController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: FileChangesController.url(options),
    method: 'post',
})

FileChangesController.definition = {
    methods: ["post"],
    url: '/file-changes',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hooks\FileChangesController::__invoke
* @see app/Http/Controllers/Hooks/FileChangesController.php:24
* @route '/file-changes'
*/
FileChangesController.url = (options?: RouteQueryOptions) => {
    return FileChangesController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\FileChangesController::__invoke
* @see app/Http/Controllers/Hooks/FileChangesController.php:24
* @route '/file-changes'
*/
FileChangesController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: FileChangesController.url(options),
    method: 'post',
})

export default FileChangesController