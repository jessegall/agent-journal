import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\ShowProcessProgressController::__invoke
* @route '/processes/progress'
*/
export const progress = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: progress.url(options),
    method: 'get',
})

progress.definition = {
    methods: ["get","head"],
    url: '/processes/progress',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ShowProcessProgressController::__invoke
* @route '/processes/progress'
*/
progress.url = (options?: RouteQueryOptions) => {
    return progress.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ShowProcessProgressController::__invoke
* @route '/processes/progress'
*/
progress.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: progress.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ShowProcessProgressController::__invoke
* @route '/processes/progress'
*/
progress.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: progress.url(options),
    method: 'head',
})

const processes = {
    progress: Object.assign(progress, progress),
}

export default processes