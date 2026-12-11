import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Comments\Http\Controllers\CreateCommentController::__invoke
* @see domain/Comments/src/Http/Controllers/CreateCommentController.php:27
* @route '/comments'
*/
const CreateCommentController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateCommentController.url(options),
    method: 'post',
})

CreateCommentController.definition = {
    methods: ["post"],
    url: '/comments',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Comments\Http\Controllers\CreateCommentController::__invoke
* @see domain/Comments/src/Http/Controllers/CreateCommentController.php:27
* @route '/comments'
*/
CreateCommentController.url = (options?: RouteQueryOptions) => {
    return CreateCommentController.definition.url + queryParams(options)
}

/**
* @see \Domain\Comments\Http\Controllers\CreateCommentController::__invoke
* @see domain/Comments/src/Http/Controllers/CreateCommentController.php:27
* @route '/comments'
*/
CreateCommentController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateCommentController.url(options),
    method: 'post',
})

/**
* @see \Domain\Comments\Http\Controllers\CreateCommentController::__invoke
* @see domain/Comments/src/Http/Controllers/CreateCommentController.php:27
* @route '/comments'
*/
const CreateCommentControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateCommentController.url(options),
    method: 'post',
})

/**
* @see \Domain\Comments\Http\Controllers\CreateCommentController::__invoke
* @see domain/Comments/src/Http/Controllers/CreateCommentController.php:27
* @route '/comments'
*/
CreateCommentControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateCommentController.url(options),
    method: 'post',
})

CreateCommentController.form = CreateCommentControllerForm

export default CreateCommentController