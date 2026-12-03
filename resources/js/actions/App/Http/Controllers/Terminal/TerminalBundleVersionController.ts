import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Terminal\TerminalBundleVersionController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleVersionController.php:15
* @route '/terminal/bundle'
*/
const TerminalBundleVersionController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TerminalBundleVersionController.url(options),
    method: 'get',
})

TerminalBundleVersionController.definition = {
    methods: ["get","head"],
    url: '/terminal/bundle',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleVersionController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleVersionController.php:15
* @route '/terminal/bundle'
*/
TerminalBundleVersionController.url = (options?: RouteQueryOptions) => {
    return TerminalBundleVersionController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleVersionController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleVersionController.php:15
* @route '/terminal/bundle'
*/
TerminalBundleVersionController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TerminalBundleVersionController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleVersionController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleVersionController.php:15
* @route '/terminal/bundle'
*/
TerminalBundleVersionController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: TerminalBundleVersionController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleVersionController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleVersionController.php:15
* @route '/terminal/bundle'
*/
const TerminalBundleVersionControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: TerminalBundleVersionController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleVersionController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleVersionController.php:15
* @route '/terminal/bundle'
*/
TerminalBundleVersionControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: TerminalBundleVersionController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Terminal\TerminalBundleVersionController::__invoke
* @see app/Http/Controllers/Terminal/TerminalBundleVersionController.php:15
* @route '/terminal/bundle'
*/
TerminalBundleVersionControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: TerminalBundleVersionController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

TerminalBundleVersionController.form = TerminalBundleVersionControllerForm

export default TerminalBundleVersionController