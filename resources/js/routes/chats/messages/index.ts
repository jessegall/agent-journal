import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\OpenChatMessageController::__invoke
* @route '/chats/{inbox}/messages/{message}'
*/
export const show = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/messages/{message}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\OpenChatMessageController::__invoke
* @route '/chats/{inbox}/messages/{message}'
*/
show.url = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions) => {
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

    return show.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{message}', parsedArgs.message.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\OpenChatMessageController::__invoke
* @route '/chats/{inbox}/messages/{message}'
*/
show.get = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\OpenChatMessageController::__invoke
* @route '/chats/{inbox}/messages/{message}'
*/
show.head = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\WriteChatMessageController::__invoke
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
* @route '/chats/{inbox}/messages'
*/
store.post = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatReactionController::addReaction
* @route '/chats/{inbox}/messages/{message}/reactions'
*/
export const addReaction = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: addReaction.url(args, options),
    method: 'post',
})

addReaction.definition = {
    methods: ["post"],
    url: '/chats/{inbox}/messages/{message}/reactions',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\ChatReactionController::addReaction
* @route '/chats/{inbox}/messages/{message}/reactions'
*/
addReaction.url = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions) => {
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

    return addReaction.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{message}', parsedArgs.message.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatReactionController::addReaction
* @route '/chats/{inbox}/messages/{message}/reactions'
*/
addReaction.post = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: addReaction.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatReactionController::removeReaction
* @route '/chats/{inbox}/messages/{message}/reactions'
*/
export const removeReaction = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: removeReaction.url(args, options),
    method: 'delete',
})

removeReaction.definition = {
    methods: ["delete"],
    url: '/chats/{inbox}/messages/{message}/reactions',
} satisfies RouteDefinition<["delete"]>

/**
* @see \Domain\Chat\Http\Controllers\ChatReactionController::removeReaction
* @route '/chats/{inbox}/messages/{message}/reactions'
*/
removeReaction.url = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions) => {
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

    return removeReaction.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace('{message}', parsedArgs.message.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatReactionController::removeReaction
* @route '/chats/{inbox}/messages/{message}/reactions'
*/
removeReaction.delete = (args: { inbox: string | number, message: string | number } | [inbox: string | number, message: string | number ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: removeReaction.url(args, options),
    method: 'delete',
})

const messages = {
    show: Object.assign(show, show),
    store: Object.assign(store, store),
    addReaction: Object.assign(addReaction, addReaction),
    removeReaction: Object.assign(removeReaction, removeReaction),
}

export default messages