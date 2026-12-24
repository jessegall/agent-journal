import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\ReadTabController::__invoke
* @route '/tab'
*/
export const read = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: read.url(options),
    method: 'get',
})

read.definition = {
    methods: ["get","head"],
    url: '/tab',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ReadTabController::__invoke
* @route '/tab'
*/
read.url = (options?: RouteQueryOptions) => {
    return read.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ReadTabController::__invoke
* @route '/tab'
*/
read.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: read.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ReadTabController::__invoke
* @route '/tab'
*/
read.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: read.url(options),
    method: 'head',
})

const tab = {
    read: Object.assign(read, read),
}

export default tab