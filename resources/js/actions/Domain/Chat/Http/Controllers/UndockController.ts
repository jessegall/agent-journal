import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\UndockController::__invoke
* @see domain/Chat/src/Http/Controllers/UndockController.php:20
* @route '/chat/dock/remove'
*/
const UndockController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UndockController.url(options),
    method: 'post',
})

UndockController.definition = {
    methods: ["post"],
    url: '/chat/dock/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\UndockController::__invoke
* @see domain/Chat/src/Http/Controllers/UndockController.php:20
* @route '/chat/dock/remove'
*/
UndockController.url = (options?: RouteQueryOptions) => {
    return UndockController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\UndockController::__invoke
* @see domain/Chat/src/Http/Controllers/UndockController.php:20
* @route '/chat/dock/remove'
*/
UndockController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UndockController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\UndockController::__invoke
* @see domain/Chat/src/Http/Controllers/UndockController.php:20
* @route '/chat/dock/remove'
*/
const UndockControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UndockController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\UndockController::__invoke
* @see domain/Chat/src/Http/Controllers/UndockController.php:20
* @route '/chat/dock/remove'
*/
UndockControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UndockController.url(options),
    method: 'post',
})

UndockController.form = UndockControllerForm

export default UndockController