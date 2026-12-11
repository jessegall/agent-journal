import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportController.php:27
* @route '/integrations/{integration}/imports'
*/
const CreateRepositoryImportController = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateRepositoryImportController.url(args, options),
    method: 'post',
})

CreateRepositoryImportController.definition = {
    methods: ["post"],
    url: '/integrations/{integration}/imports',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportController.php:27
* @route '/integrations/{integration}/imports'
*/
CreateRepositoryImportController.url = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { integration: args }
    }

    if (Array.isArray(args)) {
        args = {
            integration: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        integration: args.integration,
    }

    return CreateRepositoryImportController.definition.url
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportController.php:27
* @route '/integrations/{integration}/imports'
*/
CreateRepositoryImportController.post = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateRepositoryImportController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportController.php:27
* @route '/integrations/{integration}/imports'
*/
const CreateRepositoryImportControllerForm = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateRepositoryImportController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportController.php:27
* @route '/integrations/{integration}/imports'
*/
CreateRepositoryImportControllerForm.post = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateRepositoryImportController.url(args, options),
    method: 'post',
})

CreateRepositoryImportController.form = CreateRepositoryImportControllerForm

export default CreateRepositoryImportController