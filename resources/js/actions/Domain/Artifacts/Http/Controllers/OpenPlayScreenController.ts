import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayScreenController::__invoke
* @route '/play/screen'
*/
const OpenPlayScreenController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenPlayScreenController.url(options),
    method: 'get',
})

OpenPlayScreenController.definition = {
    methods: ["get","post","head"],
    url: '/play/screen',
} satisfies RouteDefinition<["get","post","head"]>

/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayScreenController::__invoke
* @route '/play/screen'
*/
OpenPlayScreenController.url = (options?: RouteQueryOptions) => {
    return OpenPlayScreenController.definition.url + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayScreenController::__invoke
* @route '/play/screen'
*/
OpenPlayScreenController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenPlayScreenController.url(options),
    method: 'get',
})

/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayScreenController::__invoke
* @route '/play/screen'
*/
OpenPlayScreenController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OpenPlayScreenController.url(options),
    method: 'post',
})

/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayScreenController::__invoke
* @route '/play/screen'
*/
OpenPlayScreenController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: OpenPlayScreenController.url(options),
    method: 'head',
})

export default OpenPlayScreenController