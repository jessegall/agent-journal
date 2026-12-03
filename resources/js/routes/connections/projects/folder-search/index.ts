import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\ConfirmLocalFolderController::__invoke
* @see app/Http/Controllers/Connections/ConfirmLocalFolderController.php:31
* @route '/connections/projects/folder-search/confirm'
*/
export const confirm = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: confirm.url(options),
    method: 'post',
})

confirm.definition = {
    methods: ["post"],
    url: '/connections/projects/folder-search/confirm',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Connections\ConfirmLocalFolderController::__invoke
* @see app/Http/Controllers/Connections/ConfirmLocalFolderController.php:31
* @route '/connections/projects/folder-search/confirm'
*/
confirm.url = (options?: RouteQueryOptions) => {
    return confirm.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\ConfirmLocalFolderController::__invoke
* @see app/Http/Controllers/Connections/ConfirmLocalFolderController.php:31
* @route '/connections/projects/folder-search/confirm'
*/
confirm.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: confirm.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\ConfirmLocalFolderController::__invoke
* @see app/Http/Controllers/Connections/ConfirmLocalFolderController.php:31
* @route '/connections/projects/folder-search/confirm'
*/
const confirmForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: confirm.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\ConfirmLocalFolderController::__invoke
* @see app/Http/Controllers/Connections/ConfirmLocalFolderController.php:31
* @route '/connections/projects/folder-search/confirm'
*/
confirmForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: confirm.url(options),
    method: 'post',
})

confirm.form = confirmForm

const folderSearch = {
    confirm: Object.assign(confirm, confirm),
}

export default folderSearch