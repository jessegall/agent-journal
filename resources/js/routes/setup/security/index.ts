import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\EnableTwoStepController::__invoke
* @see app/Http/Controllers/Setup/EnableTwoStepController.php:24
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
* @see app/Http/Controllers/Setup/EnableTwoStepController.php:24
* @route '/setup/security'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\EnableTwoStepController::__invoke
* @see app/Http/Controllers/Setup/EnableTwoStepController.php:24
* @route '/setup/security'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

const security = {
    store: Object.assign(store, store),
}

export default security