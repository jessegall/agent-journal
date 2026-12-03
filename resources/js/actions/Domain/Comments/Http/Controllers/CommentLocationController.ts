import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Comments\Http\Controllers\CommentLocationController::__invoke
* @see domain/Comments/src/Http/Controllers/CommentLocationController.php:14
* @route '/comments/location'
*/
const CommentLocationController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CommentLocationController.url(options),
    method: 'get',
})

CommentLocationController.definition = {
    methods: ["get","head"],
    url: '/comments/location',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Comments\Http\Controllers\CommentLocationController::__invoke
* @see domain/Comments/src/Http/Controllers/CommentLocationController.php:14
* @route '/comments/location'
*/
CommentLocationController.url = (options?: RouteQueryOptions) => {
    return CommentLocationController.definition.url + queryParams(options)
}

/**
* @see \Domain\Comments\Http\Controllers\CommentLocationController::__invoke
* @see domain/Comments/src/Http/Controllers/CommentLocationController.php:14
* @route '/comments/location'
*/
CommentLocationController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CommentLocationController.url(options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Controllers\CommentLocationController::__invoke
* @see domain/Comments/src/Http/Controllers/CommentLocationController.php:14
* @route '/comments/location'
*/
CommentLocationController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: CommentLocationController.url(options),
    method: 'head',
})

/**
* @see \Domain\Comments\Http\Controllers\CommentLocationController::__invoke
* @see domain/Comments/src/Http/Controllers/CommentLocationController.php:14
* @route '/comments/location'
*/
const CommentLocationControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CommentLocationController.url(options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Controllers\CommentLocationController::__invoke
* @see domain/Comments/src/Http/Controllers/CommentLocationController.php:14
* @route '/comments/location'
*/
CommentLocationControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CommentLocationController.url(options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Controllers\CommentLocationController::__invoke
* @see domain/Comments/src/Http/Controllers/CommentLocationController.php:14
* @route '/comments/location'
*/
CommentLocationControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: CommentLocationController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

CommentLocationController.form = CommentLocationControllerForm

export default CommentLocationController