import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Search\SearchHitsController::__invoke
* @see app/Http/Controllers/Search/SearchHitsController.php:16
* @route '/search/hits'
*/
const SearchHitsController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SearchHitsController.url(options),
    method: 'get',
})

SearchHitsController.definition = {
    methods: ["get","head"],
    url: '/search/hits',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Search\SearchHitsController::__invoke
* @see app/Http/Controllers/Search/SearchHitsController.php:16
* @route '/search/hits'
*/
SearchHitsController.url = (options?: RouteQueryOptions) => {
    return SearchHitsController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Search\SearchHitsController::__invoke
* @see app/Http/Controllers/Search/SearchHitsController.php:16
* @route '/search/hits'
*/
SearchHitsController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SearchHitsController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Search\SearchHitsController::__invoke
* @see app/Http/Controllers/Search/SearchHitsController.php:16
* @route '/search/hits'
*/
SearchHitsController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SearchHitsController.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Search\SearchHitsController::__invoke
* @see app/Http/Controllers/Search/SearchHitsController.php:16
* @route '/search/hits'
*/
const SearchHitsControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SearchHitsController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Search\SearchHitsController::__invoke
* @see app/Http/Controllers/Search/SearchHitsController.php:16
* @route '/search/hits'
*/
SearchHitsControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SearchHitsController.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Search\SearchHitsController::__invoke
* @see app/Http/Controllers/Search/SearchHitsController.php:16
* @route '/search/hits'
*/
SearchHitsControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SearchHitsController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SearchHitsController.form = SearchHitsControllerForm

export default SearchHitsController