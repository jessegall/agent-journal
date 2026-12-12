import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportSetupController.php:34
* @route '/setup/github/repositories'
*/
const CreateRepositoryImportSetupController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateRepositoryImportSetupController.url(options),
    method: 'post',
})

CreateRepositoryImportSetupController.definition = {
    methods: ["post"],
    url: '/setup/github/repositories',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportSetupController.php:34
* @route '/setup/github/repositories'
*/
CreateRepositoryImportSetupController.url = (options?: RouteQueryOptions) => {
    return CreateRepositoryImportSetupController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportSetupController.php:34
* @route '/setup/github/repositories'
*/
CreateRepositoryImportSetupController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateRepositoryImportSetupController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportSetupController.php:34
* @route '/setup/github/repositories'
*/
const CreateRepositoryImportSetupControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateRepositoryImportSetupController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportSetupController.php:34
* @route '/setup/github/repositories'
*/
CreateRepositoryImportSetupControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateRepositoryImportSetupController.url(options),
    method: 'post',
})

CreateRepositoryImportSetupController.form = CreateRepositoryImportSetupControllerForm

export default CreateRepositoryImportSetupController