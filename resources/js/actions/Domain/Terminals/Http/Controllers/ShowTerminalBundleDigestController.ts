import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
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

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleDigestController.php:21
* @route '/terminal/bundle'
*/
const ShowTerminalBundleDigestControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowTerminalBundleDigestController.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleDigestController.php:21
* @route '/terminal/bundle'
*/
ShowTerminalBundleDigestControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowTerminalBundleDigestController.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleDigestController.php:21
* @route '/terminal/bundle'
*/
ShowTerminalBundleDigestControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowTerminalBundleDigestController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ShowTerminalBundleDigestController.form = ShowTerminalBundleDigestControllerForm

export default ShowTerminalBundleDigestController