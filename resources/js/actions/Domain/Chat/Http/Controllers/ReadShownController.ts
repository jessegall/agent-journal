import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\ReadShownController::__invoke
* @see domain/Chat/src/Http/Controllers/ReadShownController.php:20
* @route '/chat/messages/read'
*/
const ReadShownController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReadShownController.url(options),
    method: 'post',
})

ReadShownController.definition = {
    methods: ["post"],
    url: '/chat/messages/read',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\ReadShownController::__invoke
* @see domain/Chat/src/Http/Controllers/ReadShownController.php:20
* @route '/chat/messages/read'
*/
ReadShownController.url = (options?: RouteQueryOptions) => {
    return ReadShownController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ReadShownController::__invoke
* @see domain/Chat/src/Http/Controllers/ReadShownController.php:20
* @route '/chat/messages/read'
*/
ReadShownController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReadShownController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ReadShownController::__invoke
* @see domain/Chat/src/Http/Controllers/ReadShownController.php:20
* @route '/chat/messages/read'
*/
const ReadShownControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReadShownController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ReadShownController::__invoke
* @see domain/Chat/src/Http/Controllers/ReadShownController.php:20
* @route '/chat/messages/read'
*/
ReadShownControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReadShownController.url(options),
    method: 'post',
})

ReadShownController.form = ReadShownControllerForm

export default ReadShownController