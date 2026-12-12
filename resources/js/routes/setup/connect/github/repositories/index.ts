import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportSetupController.php:29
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
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportSetupController.php:29
* @route '/setup/github/repositories'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\CreateRepositoryImportSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/CreateRepositoryImportSetupController.php:29
* @route '/setup/github/repositories'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

