import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\WriteChatMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/WriteChatMessageController.php:27
* @route '/chats/{inbox}/messages'
*/
const WriteChatMessageController = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: WriteChatMessageController.url(args, options),
    method: 'post',
})

WriteChatMessageController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/messages',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\WriteChatMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/WriteChatMessageController.php:27
* @route '/chats/{inbox}/messages'
*/
WriteChatMessageController.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return WriteChatMessageController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\WriteChatMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/WriteChatMessageController.php:27
* @route '/chats/{inbox}/messages'
*/
WriteChatMessageController.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: WriteChatMessageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\WriteChatMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/WriteChatMessageController.php:27
* @route '/chats/{inbox}/messages'
*/
const WriteChatMessageControllerForm = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: WriteChatMessageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\WriteChatMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/WriteChatMessageController.php:27
* @route '/chats/{inbox}/messages'
*/
WriteChatMessageControllerForm.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: WriteChatMessageController.url(args, options),
    method: 'post',
})

WriteChatMessageController.form = WriteChatMessageControllerForm

export default WriteChatMessageController