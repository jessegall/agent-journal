import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Publishing\PublishAgentFilesController::__invoke
* @route '/publications'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/publications',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Publishing\PublishAgentFilesController::__invoke
* @route '/publications'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Publishing\PublishAgentFilesController::__invoke
* @route '/publications'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

const publications = {
    store: Object.assign(store, store),
}

export default publications