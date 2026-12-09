import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\IssueEvidencePermitPageController::__invoke
* @see app/Http/Controllers/IssueEvidencePermitPageController.php:17
* @route '/processes/evidence/permits'
*/
const IssueEvidencePermitPageController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: IssueEvidencePermitPageController.url(options),
    method: 'post',
})

IssueEvidencePermitPageController.definition = {
    methods: ["post"],
    url: '/processes/evidence/permits',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\IssueEvidencePermitPageController::__invoke
* @see app/Http/Controllers/IssueEvidencePermitPageController.php:17
* @route '/processes/evidence/permits'
*/
IssueEvidencePermitPageController.url = (options?: RouteQueryOptions) => {
    return IssueEvidencePermitPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\IssueEvidencePermitPageController::__invoke
* @see app/Http/Controllers/IssueEvidencePermitPageController.php:17
* @route '/processes/evidence/permits'
*/
IssueEvidencePermitPageController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: IssueEvidencePermitPageController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\IssueEvidencePermitPageController::__invoke
* @see app/Http/Controllers/IssueEvidencePermitPageController.php:17
* @route '/processes/evidence/permits'
*/
const IssueEvidencePermitPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: IssueEvidencePermitPageController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\IssueEvidencePermitPageController::__invoke
* @see app/Http/Controllers/IssueEvidencePermitPageController.php:17
* @route '/processes/evidence/permits'
*/
IssueEvidencePermitPageControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: IssueEvidencePermitPageController.url(options),
    method: 'post',
})

IssueEvidencePermitPageController.form = IssueEvidencePermitPageControllerForm

export default IssueEvidencePermitPageController