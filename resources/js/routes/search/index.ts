import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Search\SearchHitsController::__invoke
* @see app/Http/Controllers/Search/SearchHitsController.php:16
* @route '/search/hits'
*/
export const hits = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: hits.url(options),
    method: 'get',
})

hits.definition = {
    methods: ["get","head"],
    url: '/search/hits',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Search\SearchHitsController::__invoke
* @see app/Http/Controllers/Search/SearchHitsController.php:16
* @route '/search/hits'
*/
hits.url = (options?: RouteQueryOptions) => {
    return hits.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Search\SearchHitsController::__invoke
* @see app/Http/Controllers/Search/SearchHitsController.php:16
* @route '/search/hits'
*/
hits.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: hits.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Search\SearchHitsController::__invoke
* @see app/Http/Controllers/Search/SearchHitsController.php:16
* @route '/search/hits'
*/
hits.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: hits.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Search\SearchHitsController::__invoke
* @see app/Http/Controllers/Search/SearchHitsController.php:16
* @route '/search/hits'
*/
const hitsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: hits.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Search\SearchHitsController::__invoke
* @see app/Http/Controllers/Search/SearchHitsController.php:16
* @route '/search/hits'
*/
hitsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: hits.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Search\SearchHitsController::__invoke
* @see app/Http/Controllers/Search/SearchHitsController.php:16
* @route '/search/hits'
*/
hitsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: hits.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

hits.form = hitsForm

/**
* @see \App\Http\Controllers\Search\SearchSourcesController::__invoke
* @see app/Http/Controllers/Search/SearchSourcesController.php:16
* @route '/search/sources'
*/
export const sources = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: sources.url(options),
    method: 'get',
})

sources.definition = {
    methods: ["get","head"],
    url: '/search/sources',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Search\SearchSourcesController::__invoke
* @see app/Http/Controllers/Search/SearchSourcesController.php:16
* @route '/search/sources'
*/
sources.url = (options?: RouteQueryOptions) => {
    return sources.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Search\SearchSourcesController::__invoke
* @see app/Http/Controllers/Search/SearchSourcesController.php:16
* @route '/search/sources'
*/
sources.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: sources.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Search\SearchSourcesController::__invoke
* @see app/Http/Controllers/Search/SearchSourcesController.php:16
* @route '/search/sources'
*/
sources.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: sources.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Search\SearchSourcesController::__invoke
* @see app/Http/Controllers/Search/SearchSourcesController.php:16
* @route '/search/sources'
*/
const sourcesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sources.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Search\SearchSourcesController::__invoke
* @see app/Http/Controllers/Search/SearchSourcesController.php:16
* @route '/search/sources'
*/
sourcesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sources.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Search\SearchSourcesController::__invoke
* @see app/Http/Controllers/Search/SearchSourcesController.php:16
* @route '/search/sources'
*/
sourcesForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sources.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

sources.form = sourcesForm

const search = {
    hits: Object.assign(hits, hits),
    sources: Object.assign(sources, sources),
}

export default search