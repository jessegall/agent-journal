import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \Domain\Autofill\Http\Controllers\CreateDraftController::__invoke
* @see domain/Autofill/src/Http/Controllers/CreateDraftController.php:33
* @route '/drafts'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/drafts',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Autofill\Http\Controllers\CreateDraftController::__invoke
* @see domain/Autofill/src/Http/Controllers/CreateDraftController.php:33
* @route '/drafts'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \Domain\Autofill\Http\Controllers\CreateDraftController::__invoke
* @see domain/Autofill/src/Http/Controllers/CreateDraftController.php:33
* @route '/drafts'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \Domain\Autofill\Http\Controllers\CreateDraftController::__invoke
* @see domain/Autofill/src/Http/Controllers/CreateDraftController.php:33
* @route '/drafts'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \Domain\Autofill\Http\Controllers\CreateDraftController::__invoke
* @see domain/Autofill/src/Http/Controllers/CreateDraftController.php:33
* @route '/drafts'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

const drafts = {
    store: Object.assign(store, store),
}

export default drafts