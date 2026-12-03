import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\ConfirmLocalFolderController::__invoke
* @see app/Http/Controllers/Connections/ConfirmLocalFolderController.php:31
* @route '/connections/projects/folder-search/confirm'
*/
const ConfirmLocalFolderController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConfirmLocalFolderController.url(options),
    method: 'post',
})

ConfirmLocalFolderController.definition = {
    methods: ["post"],
    url: '/connections/projects/folder-search/confirm',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Connections\ConfirmLocalFolderController::__invoke
* @see app/Http/Controllers/Connections/ConfirmLocalFolderController.php:31
* @route '/connections/projects/folder-search/confirm'
*/
ConfirmLocalFolderController.url = (options?: RouteQueryOptions) => {
    return ConfirmLocalFolderController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\ConfirmLocalFolderController::__invoke
* @see app/Http/Controllers/Connections/ConfirmLocalFolderController.php:31
* @route '/connections/projects/folder-search/confirm'
*/
ConfirmLocalFolderController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConfirmLocalFolderController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\ConfirmLocalFolderController::__invoke
* @see app/Http/Controllers/Connections/ConfirmLocalFolderController.php:31
* @route '/connections/projects/folder-search/confirm'
*/
const ConfirmLocalFolderControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConfirmLocalFolderController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\ConfirmLocalFolderController::__invoke
* @see app/Http/Controllers/Connections/ConfirmLocalFolderController.php:31
* @route '/connections/projects/folder-search/confirm'
*/
ConfirmLocalFolderControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConfirmLocalFolderController.url(options),
    method: 'post',
})

ConfirmLocalFolderController.form = ConfirmLocalFolderControllerForm

export default ConfirmLocalFolderController