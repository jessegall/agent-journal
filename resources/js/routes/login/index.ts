import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \Laravel\Fortify\Http\Controllers\AuthenticatedSessionController::store
* @see vendor/laravel/fortify/src/Http/Controllers/AuthenticatedSessionController.php:58
* @route '/login'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/login',
} satisfies RouteDefinition<["post"]>

/**
* @see \Laravel\Fortify\Http\Controllers\AuthenticatedSessionController::store
* @see vendor/laravel/fortify/src/Http/Controllers/AuthenticatedSessionController.php:58
* @route '/login'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \Laravel\Fortify\Http\Controllers\AuthenticatedSessionController::store
* @see vendor/laravel/fortify/src/Http/Controllers/AuthenticatedSessionController.php:58
* @route '/login'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \Laravel\Fortify\Http\Controllers\AuthenticatedSessionController::store
* @see vendor/laravel/fortify/src/Http/Controllers/AuthenticatedSessionController.php:58
* @route '/login'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \Laravel\Fortify\Http\Controllers\AuthenticatedSessionController::store
* @see vendor/laravel/fortify/src/Http/Controllers/AuthenticatedSessionController.php:58
* @route '/login'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \App\Http\Controllers\Web\OpeningJournalController::__invoke
* @see app/Http/Controllers/Web/OpeningJournalController.php:16
* @route '/opening'
*/
export const opening = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: opening.url(options),
    method: 'get',
})

opening.definition = {
    methods: ["get","head"],
    url: '/opening',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\OpeningJournalController::__invoke
* @see app/Http/Controllers/Web/OpeningJournalController.php:16
* @route '/opening'
*/
opening.url = (options?: RouteQueryOptions) => {
    return opening.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\OpeningJournalController::__invoke
* @see app/Http/Controllers/Web/OpeningJournalController.php:16
* @route '/opening'
*/
opening.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: opening.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\OpeningJournalController::__invoke
* @see app/Http/Controllers/Web/OpeningJournalController.php:16
* @route '/opening'
*/
opening.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: opening.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\OpeningJournalController::__invoke
* @see app/Http/Controllers/Web/OpeningJournalController.php:16
* @route '/opening'
*/
const openingForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: opening.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\OpeningJournalController::__invoke
* @see app/Http/Controllers/Web/OpeningJournalController.php:16
* @route '/opening'
*/
openingForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: opening.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\OpeningJournalController::__invoke
* @see app/Http/Controllers/Web/OpeningJournalController.php:16
* @route '/opening'
*/
openingForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: opening.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

opening.form = openingForm

const login = {
    opening: Object.assign(opening, opening),
}

export default login