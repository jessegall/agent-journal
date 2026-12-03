import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\Membership\TransferChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/TransferChatController.php:23
* @route '/chat/chats/transfer'
*/
const TransferChatController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TransferChatController.url(options),
    method: 'post',
})

TransferChatController.definition = {
    methods: ["post"],
    url: '/chat/chats/transfer',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\Membership\TransferChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/TransferChatController.php:23
* @route '/chat/chats/transfer'
*/
TransferChatController.url = (options?: RouteQueryOptions) => {
    return TransferChatController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\Membership\TransferChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/TransferChatController.php:23
* @route '/chat/chats/transfer'
*/
TransferChatController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TransferChatController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\TransferChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/TransferChatController.php:23
* @route '/chat/chats/transfer'
*/
const TransferChatControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: TransferChatController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\TransferChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/TransferChatController.php:23
* @route '/chat/chats/transfer'
*/
TransferChatControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: TransferChatController.url(options),
    method: 'post',
})

TransferChatController.form = TransferChatControllerForm

export default TransferChatController