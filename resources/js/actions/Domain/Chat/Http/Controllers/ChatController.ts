import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:24
* @route '/chats'
*/
export const home = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: home.url(options),
    method: 'get',
})

home.definition = {
    methods: ["get","head"],
    url: '/chats',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:24
* @route '/chats'
*/
home.url = (options?: RouteQueryOptions) => {
    return home.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:24
* @route '/chats'
*/
home.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: home.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:24
* @route '/chats'
*/
home.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: home.url(options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:24
* @route '/chats'
*/
const homeForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: home.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:24
* @route '/chats'
*/
homeForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: home.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:24
* @route '/chats'
*/
homeForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: home.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

home.form = homeForm

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:29
* @route '/chats/new'
*/
export const newChat = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: newChat.url(options),
    method: 'get',
})

newChat.definition = {
    methods: ["get","head"],
    url: '/chats/new',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:29
* @route '/chats/new'
*/
newChat.url = (options?: RouteQueryOptions) => {
    return newChat.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:29
* @route '/chats/new'
*/
newChat.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: newChat.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:29
* @route '/chats/new'
*/
newChat.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: newChat.url(options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:29
* @route '/chats/new'
*/
const newChatForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newChat.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:29
* @route '/chats/new'
*/
newChatForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newChat.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:29
* @route '/chats/new'
*/
newChatForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newChat.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

newChat.form = newChatForm

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:34
* @route '/chats/{conversation}'
*/
export const conversation = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: conversation.url(args, options),
    method: 'get',
})

conversation.definition = {
    methods: ["get","head"],
    url: '/chats/{conversation}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:34
* @route '/chats/{conversation}'
*/
conversation.url = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { conversation: args }
    }

    if (Array.isArray(args)) {
        args = {
            conversation: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        conversation: args.conversation,
    }

    return conversation.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:34
* @route '/chats/{conversation}'
*/
conversation.get = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: conversation.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:34
* @route '/chats/{conversation}'
*/
conversation.head = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: conversation.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:34
* @route '/chats/{conversation}'
*/
const conversationForm = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: conversation.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:34
* @route '/chats/{conversation}'
*/
conversationForm.get = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: conversation.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:34
* @route '/chats/{conversation}'
*/
conversationForm.head = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: conversation.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

conversation.form = conversationForm

/**
* @see \Domain\Chat\Http\Controllers\ChatController::terminal
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chats/{conversation}/agents/{agent}/terminal'
*/
export const terminal = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: terminal.url(args, options),
    method: 'get',
})

terminal.definition = {
    methods: ["get","head"],
    url: '/chats/{conversation}/agents/{agent}/terminal',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\ChatController::terminal
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chats/{conversation}/agents/{agent}/terminal'
*/
terminal.url = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            conversation: args[0],
            agent: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        conversation: args.conversation,
        agent: args.agent,
    }

    return terminal.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatController::terminal
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chats/{conversation}/agents/{agent}/terminal'
*/
terminal.get = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: terminal.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::terminal
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chats/{conversation}/agents/{agent}/terminal'
*/
terminal.head = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: terminal.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::terminal
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chats/{conversation}/agents/{agent}/terminal'
*/
const terminalForm = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: terminal.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::terminal
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chats/{conversation}/agents/{agent}/terminal'
*/
terminalForm.get = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: terminal.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::terminal
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chats/{conversation}/agents/{agent}/terminal'
*/
terminalForm.head = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: terminal.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

terminal.form = terminalForm

/**
* @see \Domain\Chat\Http\Controllers\ChatController::activity
* @see domain/Chat/src/Http/Controllers/ChatController.php:44
* @route '/chats/{conversation}/agents/{agent}/activity'
*/
export const activity = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: activity.url(args, options),
    method: 'get',
})

activity.definition = {
    methods: ["get","head"],
    url: '/chats/{conversation}/agents/{agent}/activity',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\ChatController::activity
* @see domain/Chat/src/Http/Controllers/ChatController.php:44
* @route '/chats/{conversation}/agents/{agent}/activity'
*/
activity.url = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            conversation: args[0],
            agent: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        conversation: args.conversation,
        agent: args.agent,
    }

    return activity.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatController::activity
* @see domain/Chat/src/Http/Controllers/ChatController.php:44
* @route '/chats/{conversation}/agents/{agent}/activity'
*/
activity.get = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: activity.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::activity
* @see domain/Chat/src/Http/Controllers/ChatController.php:44
* @route '/chats/{conversation}/agents/{agent}/activity'
*/
activity.head = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: activity.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::activity
* @see domain/Chat/src/Http/Controllers/ChatController.php:44
* @route '/chats/{conversation}/agents/{agent}/activity'
*/
const activityForm = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: activity.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::activity
* @see domain/Chat/src/Http/Controllers/ChatController.php:44
* @route '/chats/{conversation}/agents/{agent}/activity'
*/
activityForm.get = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: activity.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::activity
* @see domain/Chat/src/Http/Controllers/ChatController.php:44
* @route '/chats/{conversation}/agents/{agent}/activity'
*/
activityForm.head = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: activity.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

activity.form = activityForm

const ChatController = { home, newChat, conversation, terminal, activity }

export default ChatController