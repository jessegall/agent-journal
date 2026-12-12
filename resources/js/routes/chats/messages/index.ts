import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\WriteChatMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/WriteChatMessageController.php:29
* @route '/chats/{inbox}/messages'
*/
export const store = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/messages',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\WriteChatMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/WriteChatMessageController.php:29
* @route '/chats/{inbox}/messages'
*/
store.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return store.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\WriteChatMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/WriteChatMessageController.php:29
* @route '/chats/{inbox}/messages'
*/
store.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\WriteChatMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/WriteChatMessageController.php:29
* @route '/chats/{inbox}/messages'
*/
const storeForm = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\WriteChatMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/WriteChatMessageController.php:29
* @route '/chats/{inbox}/messages'
*/
storeForm.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(args, options),
    method: 'post',
})

store.form = storeForm

/**
* @see \Domain\Chat\Http\Controllers\ToggleChatReactionController::__invoke
* @see domain/Chat/src/Http/Controllers/ToggleChatReactionController.php:26
* @route '/chats/{inbox}/messages/{message}/reactions'
*/
export const reactions = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reactions.url(args, options),
    method: 'post',
})

reactions.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/messages/{message}/reactions',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\ToggleChatReactionController::__invoke
* @see domain/Chat/src/Http/Controllers/ToggleChatReactionController.php:26
* @route '/chats/{inbox}/messages/{message}/reactions'
*/
reactions.url = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions) => {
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

    return reactions.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{message}', parsedArgs.message.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ToggleChatReactionController::__invoke
* @see domain/Chat/src/Http/Controllers/ToggleChatReactionController.php:26
* @route '/chats/{inbox}/messages/{message}/reactions'
*/
reactions.post = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reactions.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ToggleChatReactionController::__invoke
* @see domain/Chat/src/Http/Controllers/ToggleChatReactionController.php:26
* @route '/chats/{inbox}/messages/{message}/reactions'
*/
const reactionsForm = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reactions.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ToggleChatReactionController::__invoke
* @see domain/Chat/src/Http/Controllers/ToggleChatReactionController.php:26
* @route '/chats/{inbox}/messages/{message}/reactions'
*/
reactionsForm.post = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reactions.url(args, options),
    method: 'post',
})

reactions.form = reactionsForm

const messages = {
    store: Object.assign(store, store),
    reactions: Object.assign(reactions, reactions),
}

export default messages