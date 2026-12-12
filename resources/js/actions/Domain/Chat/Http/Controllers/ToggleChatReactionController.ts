import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\ToggleChatReactionController::__invoke
* @see domain/Chat/src/Http/Controllers/ToggleChatReactionController.php:26
* @route '/chats/{inbox}/messages/{message}/reactions'
*/
const ToggleChatReactionController = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ToggleChatReactionController.url(args, options),
    method: 'post',
})

ToggleChatReactionController.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/messages/{message}/reactions',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\ToggleChatReactionController::__invoke
* @see domain/Chat/src/Http/Controllers/ToggleChatReactionController.php:26
* @route '/chats/{inbox}/messages/{message}/reactions'
*/
ToggleChatReactionController.url = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
            message: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
        message: args.message,
    }

    return ToggleChatReactionController.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{message}', parsedArgs.message.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ToggleChatReactionController::__invoke
* @see domain/Chat/src/Http/Controllers/ToggleChatReactionController.php:26
* @route '/chats/{inbox}/messages/{message}/reactions'
*/
ToggleChatReactionController.post = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ToggleChatReactionController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ToggleChatReactionController::__invoke
* @see domain/Chat/src/Http/Controllers/ToggleChatReactionController.php:26
* @route '/chats/{inbox}/messages/{message}/reactions'
*/
const ToggleChatReactionControllerForm = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ToggleChatReactionController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ToggleChatReactionController::__invoke
* @see domain/Chat/src/Http/Controllers/ToggleChatReactionController.php:26
* @route '/chats/{inbox}/messages/{message}/reactions'
*/
ToggleChatReactionControllerForm.post = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ToggleChatReactionController.url(args, options),
    method: 'post',
})

ToggleChatReactionController.form = ToggleChatReactionControllerForm

export default ToggleChatReactionController