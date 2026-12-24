import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ReadTabController::__invoke
* @route '/tab'
*/
const ReadTabController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ReadTabController.url(options),
    method: 'get',
})

ReadTabController.definition = {
    methods: ["get","head"],
    url: '/tab',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ReadTabController::__invoke
* @route '/tab'
*/
ReadTabController.url = (options?: RouteQueryOptions) => {
    return ReadTabController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ReadTabController::__invoke
* @route '/tab'
*/
ReadTabController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ReadTabController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ReadTabController::__invoke
* @route '/tab'
*/
ReadTabController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ReadTabController.url(options),
    method: 'head',
})

export default ReadTabController