import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Records\EndShareController::__invoke
* @route '/share/end'
*/
const EndShareController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: EndShareController.url(options),
    method: 'post',
})

EndShareController.definition = {
    methods: ["post"],
    url: '/share/end',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Records\EndShareController::__invoke
* @route '/share/end'
*/
EndShareController.url = (options?: RouteQueryOptions) => {
    return EndShareController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Records\EndShareController::__invoke
* @route '/share/end'
*/
EndShareController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: EndShareController.url(options),
    method: 'post',
})

export default EndShareController