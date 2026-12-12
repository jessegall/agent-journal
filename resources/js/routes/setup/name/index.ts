import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\SaveSetupNameController::__invoke
* @see Http/Controllers/Setup/SaveSetupNameController.php:19
* @route '/setup/name'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/setup/name',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setup\SaveSetupNameController::__invoke
* @see Http/Controllers/Setup/SaveSetupNameController.php:19
* @route '/setup/name'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\SaveSetupNameController::__invoke
* @see Http/Controllers/Setup/SaveSetupNameController.php:19
* @route '/setup/name'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\SaveSetupNameController::__invoke
* @see Http/Controllers/Setup/SaveSetupNameController.php:19
* @route '/setup/name'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\SaveSetupNameController::__invoke
* @see Http/Controllers/Setup/SaveSetupNameController.php:19
* @route '/setup/name'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const name = {
    store: Object.assign(store, store),
}

export default name