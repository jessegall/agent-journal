import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Records\RecordMenuController::__invoke
* @see app/Http/Controllers/Records/RecordMenuController.php:15
* @route '/records/menu'
*/
const RecordMenuController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RecordMenuController.url(options),
    method: 'get',
})

RecordMenuController.definition = {
    methods: ["get","head"],
    url: '/records/menu',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Records\RecordMenuController::__invoke
* @see app/Http/Controllers/Records/RecordMenuController.php:15
* @route '/records/menu'
*/
RecordMenuController.url = (options?: RouteQueryOptions) => {
    return RecordMenuController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Records\RecordMenuController::__invoke
* @see app/Http/Controllers/Records/RecordMenuController.php:15
* @route '/records/menu'
*/
RecordMenuController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RecordMenuController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Records\RecordMenuController::__invoke
* @see app/Http/Controllers/Records/RecordMenuController.php:15
* @route '/records/menu'
*/
RecordMenuController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RecordMenuController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Records\RecordMenuController::__invoke
* @see app/Http/Controllers/Records/RecordMenuController.php:15
* @route '/records/menu'
*/
const RecordMenuControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RecordMenuController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Records\RecordMenuController::__invoke
* @see app/Http/Controllers/Records/RecordMenuController.php:15
* @route '/records/menu'
*/
RecordMenuControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RecordMenuController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Records\RecordMenuController::__invoke
* @see app/Http/Controllers/Records/RecordMenuController.php:15
* @route '/records/menu'
*/
RecordMenuControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RecordMenuController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RecordMenuController.form = RecordMenuControllerForm

export default RecordMenuController