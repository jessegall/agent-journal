import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\FolderReportStatusController::__invoke
* @see app/Http/Controllers/Connections/FolderReportStatusController.php:18
* @route '/connections/projects/folder-report-status'
*/
const FolderReportStatusController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: FolderReportStatusController.url(options),
    method: 'get',
})

FolderReportStatusController.definition = {
    methods: ["get","head"],
    url: '/connections/projects/folder-report-status',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Connections\FolderReportStatusController::__invoke
* @see app/Http/Controllers/Connections/FolderReportStatusController.php:18
* @route '/connections/projects/folder-report-status'
*/
FolderReportStatusController.url = (options?: RouteQueryOptions) => {
    return FolderReportStatusController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\FolderReportStatusController::__invoke
* @see app/Http/Controllers/Connections/FolderReportStatusController.php:18
* @route '/connections/projects/folder-report-status'
*/
FolderReportStatusController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: FolderReportStatusController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\FolderReportStatusController::__invoke
* @see app/Http/Controllers/Connections/FolderReportStatusController.php:18
* @route '/connections/projects/folder-report-status'
*/
FolderReportStatusController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: FolderReportStatusController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Connections\FolderReportStatusController::__invoke
* @see app/Http/Controllers/Connections/FolderReportStatusController.php:18
* @route '/connections/projects/folder-report-status'
*/
const FolderReportStatusControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: FolderReportStatusController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\FolderReportStatusController::__invoke
* @see app/Http/Controllers/Connections/FolderReportStatusController.php:18
* @route '/connections/projects/folder-report-status'
*/
FolderReportStatusControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: FolderReportStatusController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\FolderReportStatusController::__invoke
* @see app/Http/Controllers/Connections/FolderReportStatusController.php:18
* @route '/connections/projects/folder-report-status'
*/
FolderReportStatusControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: FolderReportStatusController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

FolderReportStatusController.form = FolderReportStatusControllerForm

export default FolderReportStatusController