import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\CreateChatController::__invoke
* @see domain/Chat/src/Http/Controllers/CreateChatController.php:28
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
* @see domain/Chat/src/Http/Controllers/CreateChatController.php:28
* @route '/chats'
*/
CreateChatController.url = (options?: RouteQueryOptions) => {
    return CreateChatController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\CreateChatController::__invoke
* @see domain/Chat/src/Http/Controllers/CreateChatController.php:28
* @route '/chats'
*/
CreateChatController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateChatController.url(options),
    method: 'post',
})

export default CreateChatController