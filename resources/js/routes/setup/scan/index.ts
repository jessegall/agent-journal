import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\ConfirmTwoStepController::__invoke
* @see Http/Controllers/Setup/ConfirmTwoStepController.php:30
* @route '/setup/scan'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/setup/scan',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setup\ConfirmTwoStepController::__invoke
* @see Http/Controllers/Setup/ConfirmTwoStepController.php:30
* @route '/setup/scan'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\ConfirmTwoStepController::__invoke
* @see Http/Controllers/Setup/ConfirmTwoStepController.php:30
* @route '/setup/scan'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\ConfirmTwoStepController::__invoke
* @see Http/Controllers/Setup/ConfirmTwoStepController.php:30
* @route '/setup/scan'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\ConfirmTwoStepController::__invoke
* @see Http/Controllers/Setup/ConfirmTwoStepController.php:30
* @route '/setup/scan'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const scan = {
    store: Object.assign(store, store),
}

export default scan