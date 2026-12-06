import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\RecordProjectExportPathController::__invoke
* @see app/Http/Controllers/Connections/RecordProjectExportPathController.php:22
* @route '/connections/projects/folder-reports'
*/
const RecordProjectExportPathController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RecordProjectExportPathController.url(options),
    method: 'post',
})

RecordProjectExportPathController.definition = {
    methods: ["post"],
    url: '/connections/projects/folder-reports',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Connections\RecordProjectExportPathController::__invoke
* @see app/Http/Controllers/Connections/RecordProjectExportPathController.php:22
* @route '/connections/projects/folder-reports'
*/
RecordProjectExportPathController.url = (options?: RouteQueryOptions) => {
    return RecordProjectExportPathController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\RecordProjectExportPathController::__invoke
* @see app/Http/Controllers/Connections/RecordProjectExportPathController.php:22
* @route '/connections/projects/folder-reports'
*/
RecordProjectExportPathController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RecordProjectExportPathController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\RecordProjectExportPathController::__invoke
* @see app/Http/Controllers/Connections/RecordProjectExportPathController.php:22
* @route '/connections/projects/folder-reports'
*/
const RecordProjectExportPathControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RecordProjectExportPathController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\RecordProjectExportPathController::__invoke
* @see app/Http/Controllers/Connections/RecordProjectExportPathController.php:22
* @route '/connections/projects/folder-reports'
*/
RecordProjectExportPathControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RecordProjectExportPathController.url(options),
    method: 'post',
})

RecordProjectExportPathController.form = RecordProjectExportPathControllerForm

export default RecordProjectExportPathController