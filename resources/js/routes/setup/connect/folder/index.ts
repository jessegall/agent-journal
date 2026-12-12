import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\ConnectFolderSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/ConnectFolderSetupController.php:31
* @route '/setup/folder'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/setup/folder',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\ConnectFolderSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/ConnectFolderSetupController.php:31
* @route '/setup/folder'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\ConnectFolderSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/ConnectFolderSetupController.php:31
* @route '/setup/folder'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

