import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\SaveSetupCodeController::__invoke
* @route '/setup/code'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/setup/code',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setup\SaveSetupCodeController::__invoke
* @route '/setup/code'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\SaveSetupCodeController::__invoke
* @route '/setup/code'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

