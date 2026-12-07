import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Search\SearchSourcesController::__invoke
* @see app/Http/Controllers/Search/SearchSourcesController.php:16
* @route '/search/sources'
*/
const SearchSourcesController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SearchSourcesController.url(options),
    method: 'get',
})

SearchSourcesController.definition = {
    methods: ["get","head"],
    url: '/search/sources',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Search\SearchSourcesController::__invoke
* @see app/Http/Controllers/Search/SearchSourcesController.php:16
* @route '/search/sources'
*/
SearchSourcesController.url = (options?: RouteQueryOptions) => {
    return SearchSourcesController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Search\SearchSourcesController::__invoke
* @see app/Http/Controllers/Search/SearchSourcesController.php:16
* @route '/search/sources'
*/
SearchSourcesController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SearchSourcesController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Search\SearchSourcesController::__invoke
* @see app/Http/Controllers/Search/SearchSourcesController.php:16
* @route '/search/sources'
*/
SearchSourcesController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SearchSourcesController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Search\SearchSourcesController::__invoke
* @see app/Http/Controllers/Search/SearchSourcesController.php:16
* @route '/search/sources'
*/
const SearchSourcesControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SearchSourcesController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Search\SearchSourcesController::__invoke
* @see app/Http/Controllers/Search/SearchSourcesController.php:16
* @route '/search/sources'
*/
SearchSourcesControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SearchSourcesController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Search\SearchSourcesController::__invoke
* @see app/Http/Controllers/Search/SearchSourcesController.php:16
* @route '/search/sources'
*/
SearchSourcesControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SearchSourcesController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SearchSourcesController.form = SearchSourcesControllerForm

export default SearchSourcesController