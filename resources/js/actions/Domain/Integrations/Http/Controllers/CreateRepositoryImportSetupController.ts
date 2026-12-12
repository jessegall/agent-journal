import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportSetupController.php:33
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
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportSetupController.php:33
* @route '/setup/github/repositories'
*/
CreateRepositoryImportSetupController.url = (options?: RouteQueryOptions) => {
    return CreateRepositoryImportSetupController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportSetupController.php:33
* @route '/setup/github/repositories'
*/
CreateRepositoryImportSetupController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateRepositoryImportSetupController.url(options),
    method: 'post',
})

export default CreateRepositoryImportSetupController