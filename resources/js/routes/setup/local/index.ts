import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\StartLocalProjectSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/StartLocalProjectSetupController.php:33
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
* @see domain/Projects/src/Http/Controllers/StartLocalProjectSetupController.php:33
* @route '/setup/local'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\StartLocalProjectSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/StartLocalProjectSetupController.php:33
* @route '/setup/local'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\StartLocalProjectSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/StartLocalProjectSetupController.php:33
* @route '/setup/local'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\StartLocalProjectSetupController::__invoke
* @see domain/Projects/src/Http/Controllers/StartLocalProjectSetupController.php:33
* @route '/setup/local'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm
