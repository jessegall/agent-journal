import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\CreateChatController::__invoke
* @see domain/Chat/src/Http/Controllers/CreateChatController.php:27
* @route '/chats'
*/
const CreateChatController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateChatController.url(options),
    method: 'post',
})

CreateChatController.definition = {
    methods: ["post"],
    url: '/chats',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\CreateChatController::__invoke
* @see domain/Chat/src/Http/Controllers/CreateChatController.php:27
* @route '/chats'
*/
CreateChatController.url = (options?: RouteQueryOptions) => {
    return CreateChatController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\CreateChatController::__invoke
* @see domain/Chat/src/Http/Controllers/CreateChatController.php:27
* @route '/chats'
*/
CreateChatController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateChatController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\CreateChatController::__invoke
* @see domain/Chat/src/Http/Controllers/CreateChatController.php:27
* @route '/chats'
*/
const CreateChatControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateChatController.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\CreateChatController::__invoke
* @see domain/Chat/src/Http/Controllers/CreateChatController.php:27
* @route '/chats'
*/
CreateChatControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateChatController.url(options),
    method: 'post',
})

CreateChatController.form = CreateChatControllerForm

export default CreateChatController