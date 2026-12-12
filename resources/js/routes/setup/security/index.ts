import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\EnableTwoStepController::__invoke
* @see Http/Controllers/Setup/EnableTwoStepController.php:24
* @route '/setup/security'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/setup/security',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setup\EnableTwoStepController::__invoke
* @see Http/Controllers/Setup/EnableTwoStepController.php:24
* @route '/setup/security'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\EnableTwoStepController::__invoke
* @see Http/Controllers/Setup/EnableTwoStepController.php:24
* @route '/setup/security'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\EnableTwoStepController::__invoke
* @see Http/Controllers/Setup/EnableTwoStepController.php:24
* @route '/setup/security'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\EnableTwoStepController::__invoke
* @see Http/Controllers/Setup/EnableTwoStepController.php:24
* @route '/setup/security'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const security = {
    store: Object.assign(store, store),
}

export default security