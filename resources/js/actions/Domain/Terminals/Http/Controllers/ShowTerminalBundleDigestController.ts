import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleDigestController.php:21
* @route '/terminal/bundle'
*/
const ShowTerminalBundleDigestController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowTerminalBundleDigestController.url(options),
    method: 'get',
})

ShowTerminalBundleDigestController.definition = {
    methods: ["get","head"],
    url: '/terminal/bundle',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleDigestController.php:21
* @route '/terminal/bundle'
*/
ShowTerminalBundleDigestController.url = (options?: RouteQueryOptions) => {
    return ShowTerminalBundleDigestController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleDigestController.php:21
* @route '/terminal/bundle'
*/
ShowTerminalBundleDigestController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowTerminalBundleDigestController.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleDigestController.php:21
* @route '/terminal/bundle'
*/
ShowTerminalBundleDigestController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowTerminalBundleDigestController.url(options),
    method: 'head',
})

export default ShowTerminalBundleDigestController