import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Hooks\FileChangeAccessController::__invoke
* @route '/file-changes'
*/
export const access = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: access.url(options),
    method: 'get',
})

access.definition = {
    methods: ["get","head"],
    url: '/file-changes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hooks\FileChangeAccessController::__invoke
* @route '/file-changes'
*/
access.url = (options?: RouteQueryOptions) => {
    return access.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\FileChangeAccessController::__invoke
* @route '/file-changes'
*/
access.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: access.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hooks\FileChangeAccessController::__invoke
* @route '/file-changes'
*/
access.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: access.url(options),
    method: 'head',
})

