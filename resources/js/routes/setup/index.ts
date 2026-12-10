import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\CreateFirstUserController::__invoke
* @see app/Http/Controllers/Setup/CreateFirstUserController.php:24
* @route '/setup'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/setup',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setup\CreateFirstUserController::__invoke
* @see app/Http/Controllers/Setup/CreateFirstUserController.php:24
* @route '/setup'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\CreateFirstUserController::__invoke
* @see app/Http/Controllers/Setup/CreateFirstUserController.php:24
* @route '/setup'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\CreateFirstUserController::__invoke
* @see app/Http/Controllers/Setup/CreateFirstUserController.php:24
* @route '/setup'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\CreateFirstUserController::__invoke
* @see app/Http/Controllers/Setup/CreateFirstUserController.php:24
* @route '/setup'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const setup = {
    store: Object.assign(store, store),
}

export default setup