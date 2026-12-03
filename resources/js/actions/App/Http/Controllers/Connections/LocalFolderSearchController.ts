import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\LocalFolderSearchController::__invoke
* @see app/Http/Controllers/Connections/LocalFolderSearchController.php:21
* @route '/connections/projects/folder-search'
*/
const LocalFolderSearchController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: LocalFolderSearchController.url(options),
    method: 'post',
})

LocalFolderSearchController.definition = {
    methods: ["post"],
    url: '/connections/projects/folder-search',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Connections\LocalFolderSearchController::__invoke
* @see app/Http/Controllers/Connections/LocalFolderSearchController.php:21
* @route '/connections/projects/folder-search'
*/
LocalFolderSearchController.url = (options?: RouteQueryOptions) => {
    return LocalFolderSearchController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\LocalFolderSearchController::__invoke
* @see app/Http/Controllers/Connections/LocalFolderSearchController.php:21
* @route '/connections/projects/folder-search'
*/
LocalFolderSearchController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: LocalFolderSearchController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\LocalFolderSearchController::__invoke
* @see app/Http/Controllers/Connections/LocalFolderSearchController.php:21
* @route '/connections/projects/folder-search'
*/
const LocalFolderSearchControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: LocalFolderSearchController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\LocalFolderSearchController::__invoke
* @see app/Http/Controllers/Connections/LocalFolderSearchController.php:21
* @route '/connections/projects/folder-search'
*/
LocalFolderSearchControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: LocalFolderSearchController.url(options),
    method: 'post',
})

LocalFolderSearchController.form = LocalFolderSearchControllerForm

export default LocalFolderSearchController