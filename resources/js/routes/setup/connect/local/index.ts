import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\StartLocalProjectSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/StartLocalProjectSetupController.php:31
* @route '/setup/local'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/setup/local',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\StartLocalProjectSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/StartLocalProjectSetupController.php:31
* @route '/setup/local'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\StartLocalProjectSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/StartLocalProjectSetupController.php:31
* @route '/setup/local'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

