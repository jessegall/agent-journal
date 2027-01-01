import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Records\OpenShareRecordController::__invoke
* @route '/share'
*/
const OpenShareRecordController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OpenShareRecordController.url(options),
    method: 'post',
})

OpenShareRecordController.definition = {
    methods: ["post"],
    url: '/share',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Records\OpenShareRecordController::__invoke
* @route '/share'
*/
OpenShareRecordController.url = (options?: RouteQueryOptions) => {
    return OpenShareRecordController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Records\OpenShareRecordController::__invoke
* @route '/share'
*/
OpenShareRecordController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OpenShareRecordController.url(options),
    method: 'post',
})

export default OpenShareRecordController