import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\Membership\CloseChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CloseChatController.php:25
* @route '/chat/chats/close'
*/
const CloseChatController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CloseChatController.url(options),
    method: 'post',
})

CloseChatController.definition = {
    methods: ["post"],
    url: '/chat/chats/close',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\Membership\CloseChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CloseChatController.php:25
* @route '/chat/chats/close'
*/
CloseChatController.url = (options?: RouteQueryOptions) => {
    return CloseChatController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\Membership\CloseChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CloseChatController.php:25
* @route '/chat/chats/close'
*/
CloseChatController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CloseChatController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\CloseChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CloseChatController.php:25
* @route '/chat/chats/close'
*/
const CloseChatControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CloseChatController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\CloseChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CloseChatController.php:25
* @route '/chat/chats/close'
*/
CloseChatControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CloseChatController.url(options),
    method: 'post',
})

CloseChatController.form = CloseChatControllerForm

export default CloseChatController