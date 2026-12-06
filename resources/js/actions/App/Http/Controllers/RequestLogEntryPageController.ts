import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\RequestLogEntryPageController::__invoke
* @see app/Http/Controllers/RequestLogEntryPageController.php:15
* @route '/settings/request-log/{entry}'
*/
const RequestLogEntryPageController = (args: { entry: string | number } | [entry: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RequestLogEntryPageController.url(args, options),
    method: 'get',
})

RequestLogEntryPageController.definition = {
    methods: ["get","head"],
    url: '/settings/request-log/{entry}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RequestLogEntryPageController::__invoke
* @see app/Http/Controllers/RequestLogEntryPageController.php:15
* @route '/settings/request-log/{entry}'
*/
RequestLogEntryPageController.url = (args: { entry: string | number } | [entry: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { entry: args }
    }

    if (Array.isArray(args)) {
        args = {
            entry: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        entry: args.entry,
    }

    return RequestLogEntryPageController.definition.url
            .replace('{entry}', parsedArgs.entry.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RequestLogEntryPageController::__invoke
* @see app/Http/Controllers/RequestLogEntryPageController.php:15
* @route '/settings/request-log/{entry}'
*/
RequestLogEntryPageController.get = (args: { entry: string | number } | [entry: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RequestLogEntryPageController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RequestLogEntryPageController::__invoke
* @see app/Http/Controllers/RequestLogEntryPageController.php:15
* @route '/settings/request-log/{entry}'
*/
RequestLogEntryPageController.head = (args: { entry: string | number } | [entry: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RequestLogEntryPageController.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RequestLogEntryPageController::__invoke
* @see app/Http/Controllers/RequestLogEntryPageController.php:15
* @route '/settings/request-log/{entry}'
*/
const RequestLogEntryPageControllerForm = (args: { entry: string | number } | [entry: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RequestLogEntryPageController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RequestLogEntryPageController::__invoke
* @see app/Http/Controllers/RequestLogEntryPageController.php:15
* @route '/settings/request-log/{entry}'
*/
RequestLogEntryPageControllerForm.get = (args: { entry: string | number } | [entry: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RequestLogEntryPageController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RequestLogEntryPageController::__invoke
* @see app/Http/Controllers/RequestLogEntryPageController.php:15
* @route '/settings/request-log/{entry}'
*/
RequestLogEntryPageControllerForm.head = (args: { entry: string | number } | [entry: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RequestLogEntryPageController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RequestLogEntryPageController.form = RequestLogEntryPageControllerForm

export default RequestLogEntryPageController