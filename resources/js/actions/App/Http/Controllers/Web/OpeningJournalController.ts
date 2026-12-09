import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Web\OpeningJournalController::__invoke
* @see app/Http/Controllers/Web/OpeningJournalController.php:16
* @route '/opening'
*/
const OpeningJournalController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpeningJournalController.url(options),
    method: 'get',
})

OpeningJournalController.definition = {
    methods: ["get","head"],
    url: '/opening',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Web\OpeningJournalController::__invoke
* @see app/Http/Controllers/Web/OpeningJournalController.php:16
* @route '/opening'
*/
OpeningJournalController.url = (options?: RouteQueryOptions) => {
    return OpeningJournalController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Web\OpeningJournalController::__invoke
* @see app/Http/Controllers/Web/OpeningJournalController.php:16
* @route '/opening'
*/
OpeningJournalController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpeningJournalController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\OpeningJournalController::__invoke
* @see app/Http/Controllers/Web/OpeningJournalController.php:16
* @route '/opening'
*/
OpeningJournalController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: OpeningJournalController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Web\OpeningJournalController::__invoke
* @see app/Http/Controllers/Web/OpeningJournalController.php:16
* @route '/opening'
*/
const OpeningJournalControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: OpeningJournalController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\OpeningJournalController::__invoke
* @see app/Http/Controllers/Web/OpeningJournalController.php:16
* @route '/opening'
*/
OpeningJournalControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: OpeningJournalController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Web\OpeningJournalController::__invoke
* @see app/Http/Controllers/Web/OpeningJournalController.php:16
* @route '/opening'
*/
OpeningJournalControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: OpeningJournalController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

OpeningJournalController.form = OpeningJournalControllerForm

export default OpeningJournalController