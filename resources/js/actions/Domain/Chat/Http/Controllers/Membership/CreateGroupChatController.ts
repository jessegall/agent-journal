import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\Membership\CreateGroupChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CreateGroupChatController.php:25
* @route '/chat/chats'
*/
const CreateGroupChatController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateGroupChatController.url(options),
    method: 'post',
})

CreateGroupChatController.definition = {
    methods: ["post"],
    url: '/chat/chats',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\Membership\CreateGroupChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CreateGroupChatController.php:25
* @route '/chat/chats'
*/
CreateGroupChatController.url = (options?: RouteQueryOptions) => {
    return CreateGroupChatController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\Membership\CreateGroupChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CreateGroupChatController.php:25
* @route '/chat/chats'
*/
CreateGroupChatController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateGroupChatController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\CreateGroupChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CreateGroupChatController.php:25
* @route '/chat/chats'
*/
const CreateGroupChatControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateGroupChatController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\CreateGroupChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CreateGroupChatController.php:25
* @route '/chat/chats'
*/
CreateGroupChatControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateGroupChatController.url(options),
    method: 'post',
})

CreateGroupChatController.form = CreateGroupChatControllerForm

export default CreateGroupChatController