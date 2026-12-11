import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\ReadChatController::__invoke
* @see domain/Chat/src/Http/Controllers/ReadChatController.php:27
* @route '/chats/{inbox}/read'
*/
const ReadChatController = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReadChatController.url(args, options),
    method: 'post',
})

ReadChatController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/read',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\ReadChatController::__invoke
* @see domain/Chat/src/Http/Controllers/ReadChatController.php:27
* @route '/chats/{inbox}/read'
*/
ReadChatController.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ReadChatController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ReadChatController::__invoke
* @see domain/Chat/src/Http/Controllers/ReadChatController.php:27
* @route '/chats/{inbox}/read'
*/
ReadChatController.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReadChatController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ReadChatController::__invoke
* @see domain/Chat/src/Http/Controllers/ReadChatController.php:27
* @route '/chats/{inbox}/read'
*/
const ReadChatControllerForm = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReadChatController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ReadChatController::__invoke
* @see domain/Chat/src/Http/Controllers/ReadChatController.php:27
* @route '/chats/{inbox}/read'
*/
ReadChatControllerForm.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReadChatController.url(args, options),
    method: 'post',
})

ReadChatController.form = ReadChatControllerForm

export default ReadChatController