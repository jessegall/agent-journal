import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Comments\Http\Controllers\ListCommentsController::__invoke
* @see domain/Comments/src/Http/Controllers/ListCommentsController.php:14
* @route '/comments/list'
*/
const ListCommentsController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ListCommentsController.url(options),
    method: 'get',
})

ListCommentsController.definition = {
    methods: ["get","head"],
    url: '/comments/list',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Comments\Http\Controllers\ListCommentsController::__invoke
* @see domain/Comments/src/Http/Controllers/ListCommentsController.php:14
* @route '/comments/list'
*/
ListCommentsController.url = (options?: RouteQueryOptions) => {
    return ListCommentsController.definition.url + queryParams(options)
}

/**
* @see \Domain\Comments\Http\Controllers\ListCommentsController::__invoke
* @see domain/Comments/src/Http/Controllers/ListCommentsController.php:14
* @route '/comments/list'
*/
ListCommentsController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ListCommentsController.url(options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Controllers\ListCommentsController::__invoke
* @see domain/Comments/src/Http/Controllers/ListCommentsController.php:14
* @route '/comments/list'
*/
ListCommentsController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ListCommentsController.url(options),
    method: 'head',
})

/**
* @see \Domain\Comments\Http\Controllers\ListCommentsController::__invoke
* @see domain/Comments/src/Http/Controllers/ListCommentsController.php:14
* @route '/comments/list'
*/
const ListCommentsControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ListCommentsController.url(options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Controllers\ListCommentsController::__invoke
* @see domain/Comments/src/Http/Controllers/ListCommentsController.php:14
* @route '/comments/list'
*/
ListCommentsControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ListCommentsController.url(options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Controllers\ListCommentsController::__invoke
* @see domain/Comments/src/Http/Controllers/ListCommentsController.php:14
* @route '/comments/list'
*/
ListCommentsControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ListCommentsController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ListCommentsController.form = ListCommentsControllerForm

export default ListCommentsController