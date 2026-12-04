import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts'
*/
const ScriptTemplatesController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ScriptTemplatesController.url(options),
    method: 'get',
})

ScriptTemplatesController.definition = {
    methods: ["get","head"],
    url: '/scripts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts'
*/
ScriptTemplatesController.url = (options?: RouteQueryOptions) => {
    return ScriptTemplatesController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts'
*/
ScriptTemplatesController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ScriptTemplatesController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts'
*/
ScriptTemplatesController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ScriptTemplatesController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts'
*/
const ScriptTemplatesControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptTemplatesController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts'
*/
ScriptTemplatesControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptTemplatesController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts'
*/
ScriptTemplatesControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptTemplatesController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ScriptTemplatesController.form = ScriptTemplatesControllerForm

export default ScriptTemplatesController