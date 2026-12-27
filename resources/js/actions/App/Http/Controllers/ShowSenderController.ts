import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ShowSenderController::__invoke
* @route '/sender'
*/
const ShowSenderController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowSenderController.url(options),
    method: 'get',
})

ShowSenderController.definition = {
    methods: ["get","head"],
    url: '/sender',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ShowSenderController::__invoke
* @route '/sender'
*/
ShowSenderController.url = (options?: RouteQueryOptions) => {
    return ShowSenderController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ShowSenderController::__invoke
* @route '/sender'
*/
ShowSenderController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowSenderController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ShowSenderController::__invoke
* @route '/sender'
*/
ShowSenderController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowSenderController.url(options),
    method: 'head',
})

export default ShowSenderController