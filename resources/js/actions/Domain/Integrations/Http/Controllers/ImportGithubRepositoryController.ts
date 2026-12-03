import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ImportGithubRepositoryController::__invoke
* @see domain/Integrations/src/Http/Controllers/ImportGithubRepositoryController.php:20
* @route '/integrations/github/imports'
*/
const ImportGithubRepositoryController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ImportGithubRepositoryController.url(options),
    method: 'post',
})

ImportGithubRepositoryController.definition = {
    methods: ["post"],
    url: '/integrations/github/imports',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ImportGithubRepositoryController::__invoke
* @see domain/Integrations/src/Http/Controllers/ImportGithubRepositoryController.php:20
* @route '/integrations/github/imports'
*/
ImportGithubRepositoryController.url = (options?: RouteQueryOptions) => {
    return ImportGithubRepositoryController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ImportGithubRepositoryController::__invoke
* @see domain/Integrations/src/Http/Controllers/ImportGithubRepositoryController.php:20
* @route '/integrations/github/imports'
*/
ImportGithubRepositoryController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ImportGithubRepositoryController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ImportGithubRepositoryController::__invoke
* @see domain/Integrations/src/Http/Controllers/ImportGithubRepositoryController.php:20
* @route '/integrations/github/imports'
*/
const ImportGithubRepositoryControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ImportGithubRepositoryController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ImportGithubRepositoryController::__invoke
* @see domain/Integrations/src/Http/Controllers/ImportGithubRepositoryController.php:20
* @route '/integrations/github/imports'
*/
ImportGithubRepositoryControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ImportGithubRepositoryController.url(options),
    method: 'post',
})

ImportGithubRepositoryController.form = ImportGithubRepositoryControllerForm

export default ImportGithubRepositoryController