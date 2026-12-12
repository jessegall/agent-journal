import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportSetupController.php:34
* @route '/setup/github/repositories'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/setup/github/repositories',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportSetupController.php:34
* @route '/setup/github/repositories'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportSetupController.php:34
* @route '/setup/github/repositories'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportSetupController.php:34
* @route '/setup/github/repositories'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportSetupController.php:34
* @route '/setup/github/repositories'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm
