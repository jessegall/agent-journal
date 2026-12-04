import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveChatController.php:17
* @route '/chat/chats/remove'
*/
const RemoveChatController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RemoveChatController.url(options),
    method: 'post',
})

RemoveChatController.definition = {
    methods: ["post"],
    url: '/chat/chats/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveChatController.php:17
* @route '/chat/chats/remove'
*/
RemoveChatController.url = (options?: RouteQueryOptions) => {
    return RemoveChatController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveChatController.php:17
* @route '/chat/chats/remove'
*/
RemoveChatController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RemoveChatController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveChatController.php:17
* @route '/chat/chats/remove'
*/
const RemoveChatControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveChatController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveChatController.php:17
* @route '/chat/chats/remove'
*/
RemoveChatControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveChatController.url(options),
    method: 'post',
})

RemoveChatController.form = RemoveChatControllerForm

export default RemoveChatController