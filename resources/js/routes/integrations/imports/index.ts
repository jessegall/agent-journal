import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportController.php:27
* @route '/integrations/{integration}/imports'
*/
export const store = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/integrations/{integration}/imports',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportController.php:27
* @route '/integrations/{integration}/imports'
*/
store.url = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return store.definition.url
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportController.php:27
* @route '/integrations/{integration}/imports'
*/
store.post = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportController.php:27
* @route '/integrations/{integration}/imports'
*/
const storeForm = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportController.php:27
* @route '/integrations/{integration}/imports'
*/
storeForm.post = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

store.form = storeForm

const imports = {
    store: Object.assign(store, store),
}

export default imports