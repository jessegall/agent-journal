import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\ReactController::__invoke
* @see domain/Chat/src/Http/Controllers/ReactController.php:20
* @route '/chat/messages/react'
*/
const ReactController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReactController.url(options),
    method: 'post',
})

ReactController.definition = {
    methods: ["post"],
    url: '/chat/messages/react',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\ReactController::__invoke
* @see domain/Chat/src/Http/Controllers/ReactController.php:20
* @route '/chat/messages/react'
*/
ReactController.url = (options?: RouteQueryOptions) => {
    return ReactController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ReactController::__invoke
* @see domain/Chat/src/Http/Controllers/ReactController.php:20
* @route '/chat/messages/react'
*/
ReactController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReactController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ReactController::__invoke
* @see domain/Chat/src/Http/Controllers/ReactController.php:20
* @route '/chat/messages/react'
*/
const ReactControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReactController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ReactController::__invoke
* @see domain/Chat/src/Http/Controllers/ReactController.php:20
* @route '/chat/messages/react'
*/
ReactControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReactController.url(options),
    method: 'post',
})

ReactController.form = ReactControllerForm

export default ReactController