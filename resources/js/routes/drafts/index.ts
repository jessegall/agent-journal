import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../wayfinder'
/**
* @see \Domain\Autofill\Http\Controllers\CreateDraftController::__invoke
* @see domain/Autofill/src/Http/Controllers/CreateDraftController.php:40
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
* @see domain/Autofill/src/Http/Controllers/CreateDraftController.php:40
* @route '/drafts'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \Domain\Autofill\Http\Controllers\CreateDraftController::__invoke
* @see domain/Autofill/src/Http/Controllers/CreateDraftController.php:40
* @route '/drafts'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

const drafts = {
    store: Object.assign(store, store),
}

export default drafts