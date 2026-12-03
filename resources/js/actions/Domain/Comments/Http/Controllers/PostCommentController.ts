import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Comments\Http\Controllers\PostCommentController::__invoke
* @see domain/Comments/src/Http/Controllers/PostCommentController.php:29
* @route '/comments/post'
*/
const PostCommentController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PostCommentController.url(options),
    method: 'post',
})

PostCommentController.definition = {
    methods: ["post"],
    url: '/comments/post',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Comments\Http\Controllers\PostCommentController::__invoke
* @see domain/Comments/src/Http/Controllers/PostCommentController.php:29
* @route '/comments/post'
*/
PostCommentController.url = (options?: RouteQueryOptions) => {
    return PostCommentController.definition.url + queryParams(options)
}

/**
* @see \Domain\Comments\Http\Controllers\PostCommentController::__invoke
* @see domain/Comments/src/Http/Controllers/PostCommentController.php:29
* @route '/comments/post'
*/
PostCommentController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PostCommentController.url(options),
    method: 'post',
})

/**
* @see \Domain\Comments\Http\Controllers\PostCommentController::__invoke
* @see domain/Comments/src/Http/Controllers/PostCommentController.php:29
* @route '/comments/post'
*/
const PostCommentControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: PostCommentController.url(options),
    method: 'post',
})

/**
* @see \Domain\Comments\Http\Controllers\PostCommentController::__invoke
* @see domain/Comments/src/Http/Controllers/PostCommentController.php:29
* @route '/comments/post'
*/
PostCommentControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: PostCommentController.url(options),
    method: 'post',
})

PostCommentController.form = PostCommentControllerForm

export default PostCommentController