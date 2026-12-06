import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\SendMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/SendMessageController.php:22
* @route '/chat/messages'
*/
const SendMessageController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SendMessageController.url(options),
    method: 'post',
})

SendMessageController.definition = {
    methods: ["post"],
    url: '/chat/messages',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\SendMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/SendMessageController.php:22
* @route '/chat/messages'
*/
SendMessageController.url = (options?: RouteQueryOptions) => {
    return SendMessageController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\SendMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/SendMessageController.php:22
* @route '/chat/messages'
*/
SendMessageController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SendMessageController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\SendMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/SendMessageController.php:22
* @route '/chat/messages'
*/
const SendMessageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SendMessageController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\SendMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/SendMessageController.php:22
* @route '/chat/messages'
*/
SendMessageControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SendMessageController.url(options),
    method: 'post',
})

SendMessageController.form = SendMessageControllerForm

export default SendMessageController