import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Records\ShowShareController::__invoke
* @route '/share/show'
*/
const ShowShareController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowShareController.url(options),
    method: 'post',
})

ShowShareController.definition = {
    methods: ["post"],
    url: '/share/show',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Records\ShowShareController::__invoke
* @route '/share/show'
*/
ShowShareController.url = (options?: RouteQueryOptions) => {
    return ShowShareController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Records\ShowShareController::__invoke
* @route '/share/show'
*/
ShowShareController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowShareController.url(options),
    method: 'post',
})

export default ShowShareController