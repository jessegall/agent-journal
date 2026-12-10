import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\ReactToMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/ReactToMessageController.php:22
* @route '/chat/messages/react'
*/
const ReactToMessageController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReactToMessageController.url(options),
    method: 'post',
})

ReactToMessageController.definition = {
    methods: ["post"],
    url: '/chat/messages/react',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\ReactToMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/ReactToMessageController.php:22
* @route '/chat/messages/react'
*/
ReactToMessageController.url = (options?: RouteQueryOptions) => {
    return ReactToMessageController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ReactToMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/ReactToMessageController.php:22
* @route '/chat/messages/react'
*/
ReactToMessageController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReactToMessageController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ReactToMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/ReactToMessageController.php:22
* @route '/chat/messages/react'
*/
const ReactToMessageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReactToMessageController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ReactToMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/ReactToMessageController.php:22
* @route '/chat/messages/react'
*/
ReactToMessageControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReactToMessageController.url(options),
    method: 'post',
})

ReactToMessageController.form = ReactToMessageControllerForm

export default ReactToMessageController