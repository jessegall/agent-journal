import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ImportRuleProposalsPageController::__invoke
* @see app/Http/Controllers/ImportRuleProposalsPageController.php:17
* @route '/processes/proposals/import'
*/
const ImportRuleProposalsPageController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ImportRuleProposalsPageController.url(options),
    method: 'post',
})

ImportRuleProposalsPageController.definition = {
    methods: ["post"],
    url: '/processes/proposals/import',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ImportRuleProposalsPageController::__invoke
* @see app/Http/Controllers/ImportRuleProposalsPageController.php:17
* @route '/processes/proposals/import'
*/
ImportRuleProposalsPageController.url = (options?: RouteQueryOptions) => {
    return ImportRuleProposalsPageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ImportRuleProposalsPageController::__invoke
* @see app/Http/Controllers/ImportRuleProposalsPageController.php:17
* @route '/processes/proposals/import'
*/
ImportRuleProposalsPageController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ImportRuleProposalsPageController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ImportRuleProposalsPageController::__invoke
* @see app/Http/Controllers/ImportRuleProposalsPageController.php:17
* @route '/processes/proposals/import'
*/
const ImportRuleProposalsPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ImportRuleProposalsPageController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ImportRuleProposalsPageController::__invoke
* @see app/Http/Controllers/ImportRuleProposalsPageController.php:17
* @route '/processes/proposals/import'
*/
ImportRuleProposalsPageControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ImportRuleProposalsPageController.url(options),
    method: 'post',
})

ImportRuleProposalsPageController.form = ImportRuleProposalsPageControllerForm

export default ImportRuleProposalsPageController