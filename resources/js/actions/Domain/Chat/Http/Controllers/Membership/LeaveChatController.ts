import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\Membership\LeaveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/LeaveChatController.php:22
* @route '/chat/chats/leave'
*/
const LeaveChatController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: LeaveChatController.url(options),
    method: 'post',
})

LeaveChatController.definition = {
    methods: ["post"],
    url: '/chat/chats/leave',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\Membership\LeaveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/LeaveChatController.php:22
* @route '/chat/chats/leave'
*/
LeaveChatController.url = (options?: RouteQueryOptions) => {
    return LeaveChatController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\Membership\LeaveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/LeaveChatController.php:22
* @route '/chat/chats/leave'
*/
LeaveChatController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: LeaveChatController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\LeaveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/LeaveChatController.php:22
* @route '/chat/chats/leave'
*/
const LeaveChatControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: LeaveChatController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\LeaveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/LeaveChatController.php:22
* @route '/chat/chats/leave'
*/
LeaveChatControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: LeaveChatController.url(options),
    method: 'post',
})

LeaveChatController.form = LeaveChatControllerForm

export default LeaveChatController