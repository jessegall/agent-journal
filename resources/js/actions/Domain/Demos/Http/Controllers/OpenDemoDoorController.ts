import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Demos\Http\Controllers\OpenDemoDoorController::__invoke
* @route '/demo-door/open'
*/
const OpenDemoDoorController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OpenDemoDoorController.url(options),
    method: 'post',
})

OpenDemoDoorController.definition = {
    methods: ["post"],
    url: '/demo-door/open',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Demos\Http\Controllers\OpenDemoDoorController::__invoke
* @route '/demo-door/open'
*/
OpenDemoDoorController.url = (options?: RouteQueryOptions) => {
    return OpenDemoDoorController.definition.url + queryParams(options)
}

/**
* @see \Domain\Demos\Http\Controllers\OpenDemoDoorController::__invoke
* @route '/demo-door/open'
*/
OpenDemoDoorController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OpenDemoDoorController.url(options),
    method: 'post',
})

export default OpenDemoDoorController