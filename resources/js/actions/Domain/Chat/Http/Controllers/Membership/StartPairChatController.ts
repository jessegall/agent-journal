import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\Membership\StartPairChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/StartPairChatController.php:26
* @route '/chat/chats/pair'
*/
const StartPairChatController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartPairChatController.url(options),
    method: 'post',
})

StartPairChatController.definition = {
    methods: ["post"],
    url: '/chat/chats/pair',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\Membership\StartPairChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/StartPairChatController.php:26
* @route '/chat/chats/pair'
*/
StartPairChatController.url = (options?: RouteQueryOptions) => {
    return StartPairChatController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\Membership\StartPairChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/StartPairChatController.php:26
* @route '/chat/chats/pair'
*/
StartPairChatController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartPairChatController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\StartPairChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/StartPairChatController.php:26
* @route '/chat/chats/pair'
*/
const StartPairChatControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartPairChatController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\StartPairChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/StartPairChatController.php:26
* @route '/chat/chats/pair'
*/
StartPairChatControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartPairChatController.url(options),
    method: 'post',
})

StartPairChatController.form = StartPairChatControllerForm

export default StartPairChatController