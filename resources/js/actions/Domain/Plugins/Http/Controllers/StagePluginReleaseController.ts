import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Plugins\Http\Controllers\StagePluginReleaseController::__invoke
* @route '/plugins'
*/
const StagePluginReleaseController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StagePluginReleaseController.url(options),
    method: 'post',
})

StagePluginReleaseController.definition = {
    methods: ["post"],
    url: '/plugins',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\StagePluginReleaseController::__invoke
* @route '/plugins'
*/
StagePluginReleaseController.url = (options?: RouteQueryOptions) => {
    return StagePluginReleaseController.definition.url + queryParams(options)
}

/**
* @see \Domain\Plugins\Http\Controllers\StagePluginReleaseController::__invoke
* @route '/plugins'
*/
StagePluginReleaseController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StagePluginReleaseController.url(options),
    method: 'post',
})

export default StagePluginReleaseController