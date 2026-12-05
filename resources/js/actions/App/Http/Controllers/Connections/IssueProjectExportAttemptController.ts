import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\IssueProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/IssueProjectExportAttemptController.php:22
* @route '/connections/projects/folder-attempts'
*/
const IssueProjectExportAttemptController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: IssueProjectExportAttemptController.url(options),
    method: 'post',
})

IssueProjectExportAttemptController.definition = {
    methods: ["post"],
    url: '/connections/projects/folder-attempts',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Connections\IssueProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/IssueProjectExportAttemptController.php:22
* @route '/connections/projects/folder-attempts'
*/
IssueProjectExportAttemptController.url = (options?: RouteQueryOptions) => {
    return IssueProjectExportAttemptController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\IssueProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/IssueProjectExportAttemptController.php:22
* @route '/connections/projects/folder-attempts'
*/
IssueProjectExportAttemptController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: IssueProjectExportAttemptController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\IssueProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/IssueProjectExportAttemptController.php:22
* @route '/connections/projects/folder-attempts'
*/
const IssueProjectExportAttemptControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: IssueProjectExportAttemptController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\IssueProjectExportAttemptController::__invoke
* @see app/Http/Controllers/Connections/IssueProjectExportAttemptController.php:22
* @route '/connections/projects/folder-attempts'
*/
IssueProjectExportAttemptControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: IssueProjectExportAttemptController.url(options),
    method: 'post',
})

IssueProjectExportAttemptController.form = IssueProjectExportAttemptControllerForm

export default IssueProjectExportAttemptController