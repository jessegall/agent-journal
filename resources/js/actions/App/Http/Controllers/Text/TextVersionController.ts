import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Text\TextVersionController::__invoke
* @see app/Http/Controllers/Text/TextVersionController.php:15
* @route '/text/version'
*/
const TextVersionController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TextVersionController.url(options),
    method: 'get',
})

TextVersionController.definition = {
    methods: ["get","head"],
    url: '/text/version',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Text\TextVersionController::__invoke
* @see app/Http/Controllers/Text/TextVersionController.php:15
* @route '/text/version'
*/
TextVersionController.url = (options?: RouteQueryOptions) => {
    return TextVersionController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Text\TextVersionController::__invoke
* @see app/Http/Controllers/Text/TextVersionController.php:15
* @route '/text/version'
*/
TextVersionController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TextVersionController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Text\TextVersionController::__invoke
* @see app/Http/Controllers/Text/TextVersionController.php:15
* @route '/text/version'
*/
TextVersionController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: TextVersionController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Text\TextVersionController::__invoke
* @see app/Http/Controllers/Text/TextVersionController.php:15
* @route '/text/version'
*/
const TextVersionControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: TextVersionController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Text\TextVersionController::__invoke
* @see app/Http/Controllers/Text/TextVersionController.php:15
* @route '/text/version'
*/
TextVersionControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: TextVersionController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Text\TextVersionController::__invoke
* @see app/Http/Controllers/Text/TextVersionController.php:15
* @route '/text/version'
*/
TextVersionControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: TextVersionController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

TextVersionController.form = TextVersionControllerForm

export default TextVersionController