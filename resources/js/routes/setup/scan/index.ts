import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\ConfirmTwoStepController::__invoke
* @see app/Http/Controllers/Setup/ConfirmTwoStepController.php:33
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
* @see app/Http/Controllers/Setup/ConfirmTwoStepController.php:33
* @route '/setup/scan'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\ConfirmTwoStepController::__invoke
* @see app/Http/Controllers/Setup/ConfirmTwoStepController.php:33
* @route '/setup/scan'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

const scan = {
    store: Object.assign(store, store),
}

export default scan