import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\RenameChatController::__invoke
* @see domain/Chat/src/Http/Controllers/RenameChatController.php:17
* @route '/chat/chats/{chat}/rename'
*/
const RenameChatController = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RenameChatController.url(args, options),
    method: 'post',
})

RenameChatController.definition = {
    methods: ["post"],
    url: '/chat/chats/{chat}/rename',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\RenameChatController::__invoke
* @see domain/Chat/src/Http/Controllers/RenameChatController.php:17
* @route '/chat/chats/{chat}/rename'
*/
RenameChatController.url = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { chat: args }
    }

    if (Array.isArray(args)) {
        args = {
            chat: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        chat: args.chat,
    }

    return RenameChatController.definition.url
            .replace('{chat}', parsedArgs.chat.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\RenameChatController::__invoke
* @see domain/Chat/src/Http/Controllers/RenameChatController.php:17
* @route '/chat/chats/{chat}/rename'
*/
RenameChatController.post = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RenameChatController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\RenameChatController::__invoke
* @see domain/Chat/src/Http/Controllers/RenameChatController.php:17
* @route '/chat/chats/{chat}/rename'
*/
const RenameChatControllerForm = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RenameChatController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\RenameChatController::__invoke
* @see domain/Chat/src/Http/Controllers/RenameChatController.php:17
* @route '/chat/chats/{chat}/rename'
*/
RenameChatControllerForm.post = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RenameChatController.url(args, options),
    method: 'post',
})

RenameChatController.form = RenameChatControllerForm

export default RenameChatController