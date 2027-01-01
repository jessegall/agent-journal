import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Records\PreviewShareController::__invoke
* @route '/share/preview'
*/
const PreviewShareController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PreviewShareController.url(options),
    method: 'post',
})

PreviewShareController.definition = {
    methods: ["post"],
    url: '/share/preview',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Records\PreviewShareController::__invoke
* @route '/share/preview'
*/
PreviewShareController.url = (options?: RouteQueryOptions) => {
    return PreviewShareController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Records\PreviewShareController::__invoke
* @route '/share/preview'
*/
PreviewShareController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PreviewShareController.url(options),
    method: 'post',
})

export default PreviewShareController