import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\IssueGithubHandoverController::__invoke
* @see domain/Integrations/src/Http/Controllers/IssueGithubHandoverController.php:24
* @route '/integrations/github/handovers'
*/
const IssueGithubHandoverController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: IssueGithubHandoverController.url(options),
    method: 'post',
})

IssueGithubHandoverController.definition = {
    methods: ["post"],
    url: '/integrations/github/handovers',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\IssueGithubHandoverController::__invoke
* @see domain/Integrations/src/Http/Controllers/IssueGithubHandoverController.php:24
* @route '/integrations/github/handovers'
*/
IssueGithubHandoverController.url = (options?: RouteQueryOptions) => {
    return IssueGithubHandoverController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\IssueGithubHandoverController::__invoke
* @see domain/Integrations/src/Http/Controllers/IssueGithubHandoverController.php:24
* @route '/integrations/github/handovers'
*/
IssueGithubHandoverController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: IssueGithubHandoverController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\IssueGithubHandoverController::__invoke
* @see domain/Integrations/src/Http/Controllers/IssueGithubHandoverController.php:24
* @route '/integrations/github/handovers'
*/
const IssueGithubHandoverControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: IssueGithubHandoverController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\IssueGithubHandoverController::__invoke
* @see domain/Integrations/src/Http/Controllers/IssueGithubHandoverController.php:24
* @route '/integrations/github/handovers'
*/
IssueGithubHandoverControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: IssueGithubHandoverController.url(options),
    method: 'post',
})

IssueGithubHandoverController.form = IssueGithubHandoverControllerForm

export default IssueGithubHandoverController