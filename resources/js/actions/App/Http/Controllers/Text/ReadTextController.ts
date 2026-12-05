import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Text\ReadTextController::__invoke
* @see app/Http/Controllers/Text/ReadTextController.php:17
* @route '/text/read'
*/
const ReadTextController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ReadTextController.url(options),
    method: 'get',
})

ReadTextController.definition = {
    methods: ["get","head"],
    url: '/text/read',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Text\ReadTextController::__invoke
* @see app/Http/Controllers/Text/ReadTextController.php:17
* @route '/text/read'
*/
ReadTextController.url = (options?: RouteQueryOptions) => {
    return ReadTextController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Text\ReadTextController::__invoke
* @see app/Http/Controllers/Text/ReadTextController.php:17
* @route '/text/read'
*/
ReadTextController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ReadTextController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Text\ReadTextController::__invoke
* @see app/Http/Controllers/Text/ReadTextController.php:17
* @route '/text/read'
*/
ReadTextController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ReadTextController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Text\ReadTextController::__invoke
* @see app/Http/Controllers/Text/ReadTextController.php:17
* @route '/text/read'
*/
const ReadTextControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ReadTextController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Text\ReadTextController::__invoke
* @see app/Http/Controllers/Text/ReadTextController.php:17
* @route '/text/read'
*/
ReadTextControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ReadTextController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Text\ReadTextController::__invoke
* @see app/Http/Controllers/Text/ReadTextController.php:17
* @route '/text/read'
*/
ReadTextControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ReadTextController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ReadTextController.form = ReadTextControllerForm

export default ReadTextController