import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \Domain\Comments\Http\Controllers\PostCommentController::__invoke
* @see domain/Comments/src/Http/Controllers/PostCommentController.php:29
* @route '/comments/post'
*/
export const post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: post.url(options),
    method: 'post',
})

post.definition = {
    methods: ["post"],
    url: '/comments/post',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Comments\Http\Controllers\PostCommentController::__invoke
* @see domain/Comments/src/Http/Controllers/PostCommentController.php:29
* @route '/comments/post'
*/
post.url = (options?: RouteQueryOptions) => {
    return post.definition.url + queryParams(options)
}

/**
* @see \Domain\Comments\Http\Controllers\PostCommentController::__invoke
* @see domain/Comments/src/Http/Controllers/PostCommentController.php:29
* @route '/comments/post'
*/
post.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: post.url(options),
    method: 'post',
})

/**
* @see \Domain\Comments\Http\Controllers\PostCommentController::__invoke
* @see domain/Comments/src/Http/Controllers/PostCommentController.php:29
* @route '/comments/post'
*/
const postForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: post.url(options),
    method: 'post',
})

/**
* @see \Domain\Comments\Http\Controllers\PostCommentController::__invoke
* @see domain/Comments/src/Http/Controllers/PostCommentController.php:29
* @route '/comments/post'
*/
postForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: post.url(options),
    method: 'post',
})

post.form = postForm

/**
* @see \Domain\Comments\Http\Controllers\ListCommentsController::__invoke
* @see domain/Comments/src/Http/Controllers/ListCommentsController.php:12
* @route '/comments/list'
*/
export const list = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: list.url(options),
    method: 'get',
})

list.definition = {
    methods: ["get","head"],
    url: '/comments/list',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Comments\Http\Controllers\ListCommentsController::__invoke
* @see domain/Comments/src/Http/Controllers/ListCommentsController.php:12
* @route '/comments/list'
*/
list.url = (options?: RouteQueryOptions) => {
    return list.definition.url + queryParams(options)
}

/**
* @see \Domain\Comments\Http\Controllers\ListCommentsController::__invoke
* @see domain/Comments/src/Http/Controllers/ListCommentsController.php:12
* @route '/comments/list'
*/
list.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: list.url(options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Controllers\ListCommentsController::__invoke
* @see domain/Comments/src/Http/Controllers/ListCommentsController.php:12
* @route '/comments/list'
*/
list.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: list.url(options),
    method: 'head',
})

/**
* @see \Domain\Comments\Http\Controllers\ListCommentsController::__invoke
* @see domain/Comments/src/Http/Controllers/ListCommentsController.php:12
* @route '/comments/list'
*/
const listForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url(options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Controllers\ListCommentsController::__invoke
* @see domain/Comments/src/Http/Controllers/ListCommentsController.php:12
* @route '/comments/list'
*/
listForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url(options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Controllers\ListCommentsController::__invoke
* @see domain/Comments/src/Http/Controllers/ListCommentsController.php:12
* @route '/comments/list'
*/
listForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

list.form = listForm

/**
* @see \Domain\Comments\Http\Controllers\CommentLocationController::__invoke
* @see domain/Comments/src/Http/Controllers/CommentLocationController.php:14
* @route '/comments/location'
*/
export const location = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: location.url(options),
    method: 'get',
})

location.definition = {
    methods: ["get","head"],
    url: '/comments/location',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Comments\Http\Controllers\CommentLocationController::__invoke
* @see domain/Comments/src/Http/Controllers/CommentLocationController.php:14
* @route '/comments/location'
*/
location.url = (options?: RouteQueryOptions) => {
    return location.definition.url + queryParams(options)
}

/**
* @see \Domain\Comments\Http\Controllers\CommentLocationController::__invoke
* @see domain/Comments/src/Http/Controllers/CommentLocationController.php:14
* @route '/comments/location'
*/
location.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: location.url(options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Controllers\CommentLocationController::__invoke
* @see domain/Comments/src/Http/Controllers/CommentLocationController.php:14
* @route '/comments/location'
*/
location.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: location.url(options),
    method: 'head',
})

/**
* @see \Domain\Comments\Http\Controllers\CommentLocationController::__invoke
* @see domain/Comments/src/Http/Controllers/CommentLocationController.php:14
* @route '/comments/location'
*/
const locationForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: location.url(options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Controllers\CommentLocationController::__invoke
* @see domain/Comments/src/Http/Controllers/CommentLocationController.php:14
* @route '/comments/location'
*/
locationForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: location.url(options),
    method: 'get',
})

/**
* @see \Domain\Comments\Http\Controllers\CommentLocationController::__invoke
* @see domain/Comments/src/Http/Controllers/CommentLocationController.php:14
* @route '/comments/location'
*/
locationForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: location.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

location.form = locationForm

const comments = {
    post: Object.assign(post, post),
    list: Object.assign(list, list),
    location: Object.assign(location, location),
}

export default comments