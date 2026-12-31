import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayPageController::__invoke
* @route '/play'
*/
const OpenPlayPageController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenPlayPageController.url(options),
    method: 'get',
})

OpenPlayPageController.definition = {
    methods: ["get","post","head"],
    url: '/play',
} satisfies RouteDefinition<["get","post","head"]>

/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayPageController::__invoke
* @route '/play'
*/
OpenPlayPageController.url = (options?: RouteQueryOptions) => {
    return OpenPlayPageController.definition.url + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayPageController::__invoke
* @route '/play'
*/
OpenPlayPageController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenPlayPageController.url(options),
    method: 'get',
})

/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayPageController::__invoke
* @route '/play'
*/
OpenPlayPageController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OpenPlayPageController.url(options),
    method: 'post',
})

/**
* @see \Domain\Artifacts\Http\Controllers\OpenPlayPageController::__invoke
* @route '/play'
*/
OpenPlayPageController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: OpenPlayPageController.url(options),
    method: 'head',
})

export default OpenPlayPageController