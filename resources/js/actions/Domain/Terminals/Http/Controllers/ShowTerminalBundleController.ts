import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleController.php:22
* @route '/terminal/bundle/{digest}'
*/
const ShowTerminalBundleController = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowTerminalBundleController.url(args, options),
    method: 'get',
})

ShowTerminalBundleController.definition = {
    methods: ["get","head"],
    url: '/terminal/bundle/{digest}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleController.php:22
* @route '/terminal/bundle/{digest}'
*/
ShowTerminalBundleController.url = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { digest: args }
    }

    if (Array.isArray(args)) {
        args = {
            digest: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        digest: args.digest,
    }

    return ShowTerminalBundleController.definition.url
            .replace('{digest}', parsedArgs.digest.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleController.php:22
* @route '/terminal/bundle/{digest}'
*/
ShowTerminalBundleController.get = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowTerminalBundleController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleController.php:22
* @route '/terminal/bundle/{digest}'
*/
ShowTerminalBundleController.head = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowTerminalBundleController.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleController.php:22
* @route '/terminal/bundle/{digest}'
*/
const ShowTerminalBundleControllerForm = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowTerminalBundleController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleController.php:22
* @route '/terminal/bundle/{digest}'
*/
ShowTerminalBundleControllerForm.get = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowTerminalBundleController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleController::__invoke
* @see domain/Terminals/src/Http/Controllers/ShowTerminalBundleController.php:22
* @route '/terminal/bundle/{digest}'
*/
ShowTerminalBundleControllerForm.head = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowTerminalBundleController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ShowTerminalBundleController.form = ShowTerminalBundleControllerForm

export default ShowTerminalBundleController