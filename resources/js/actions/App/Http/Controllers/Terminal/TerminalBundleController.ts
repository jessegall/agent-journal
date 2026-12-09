import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Terminal\TerminalBundleController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleController.php:16
* @route '/terminal/bundle/{digest}'
*/
const TerminalBundleController = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TerminalBundleController.url(args, options),
    method: 'get',
})

TerminalBundleController.definition = {
    methods: ["get","head"],
    url: '/terminal/bundle/{digest}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleController.php:16
* @route '/terminal/bundle/{digest}'
*/
TerminalBundleController.url = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return TerminalBundleController.definition.url
            .replace('{digest}', parsedArgs.digest.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleController.php:16
* @route '/terminal/bundle/{digest}'
*/
TerminalBundleController.get = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TerminalBundleController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleController.php:16
* @route '/terminal/bundle/{digest}'
*/
TerminalBundleController.head = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: TerminalBundleController.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleController.php:16
* @route '/terminal/bundle/{digest}'
*/
const TerminalBundleControllerForm = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: TerminalBundleController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleController.php:16
* @route '/terminal/bundle/{digest}'
*/
TerminalBundleControllerForm.get = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: TerminalBundleController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleController.php:16
* @route '/terminal/bundle/{digest}'
*/
TerminalBundleControllerForm.head = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: TerminalBundleController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

TerminalBundleController.form = TerminalBundleControllerForm

export default TerminalBundleController