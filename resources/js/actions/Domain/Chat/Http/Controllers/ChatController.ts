import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\ChatController::index
* @see domain/Chat/src/Http/Controllers/ChatController.php:22
* @route '/chats'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/chats',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\ChatController::index
* @see domain/Chat/src/Http/Controllers/ChatController.php:22
* @route '/chats'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatController::index
* @see domain/Chat/src/Http/Controllers/ChatController.php:22
* @route '/chats'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::index
* @see domain/Chat/src/Http/Controllers/ChatController.php:22
* @route '/chats'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::index
* @see domain/Chat/src/Http/Controllers/ChatController.php:22
* @route '/chats'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::index
* @see domain/Chat/src/Http/Controllers/ChatController.php:22
* @route '/chats'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::index
* @see domain/Chat/src/Http/Controllers/ChatController.php:22
* @route '/chats'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newMethod
* @see domain/Chat/src/Http/Controllers/ChatController.php:27
* @route '/chats/new'
*/
export const newMethod = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: newMethod.url(options),
    method: 'get',
})

newMethod.definition = {
    methods: ["get","head"],
    url: '/chats/new',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newMethod
* @see domain/Chat/src/Http/Controllers/ChatController.php:27
* @route '/chats/new'
*/
newMethod.url = (options?: RouteQueryOptions) => {
    return newMethod.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newMethod
* @see domain/Chat/src/Http/Controllers/ChatController.php:27
* @route '/chats/new'
*/
newMethod.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: newMethod.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newMethod
* @see domain/Chat/src/Http/Controllers/ChatController.php:27
* @route '/chats/new'
*/
newMethod.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: newMethod.url(options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newMethod
* @see domain/Chat/src/Http/Controllers/ChatController.php:27
* @route '/chats/new'
*/
const newMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newMethod.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newMethod
* @see domain/Chat/src/Http/Controllers/ChatController.php:27
* @route '/chats/new'
*/
newMethodForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newMethod.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newMethod
* @see domain/Chat/src/Http/Controllers/ChatController.php:27
* @route '/chats/new'
*/
newMethodForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newMethod.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

newMethod.form = newMethodForm

/**
* @see \Domain\Chat\Http\Controllers\ChatController::chat
* @see domain/Chat/src/Http/Controllers/ChatController.php:32
* @route '/chats/{conversation}'
*/
export const chat = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: chat.url(args, options),
    method: 'get',
})

chat.definition = {
    methods: ["get","head"],
    url: '/chats/{conversation}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\ChatController::chat
* @see domain/Chat/src/Http/Controllers/ChatController.php:32
* @route '/chats/{conversation}'
*/
chat.url = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return chat.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatController::chat
* @see domain/Chat/src/Http/Controllers/ChatController.php:32
* @route '/chats/{conversation}'
*/
chat.get = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: chat.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::chat
* @see domain/Chat/src/Http/Controllers/ChatController.php:32
* @route '/chats/{conversation}'
*/
chat.head = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: chat.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::chat
* @see domain/Chat/src/Http/Controllers/ChatController.php:32
* @route '/chats/{conversation}'
*/
const chatForm = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: chat.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::chat
* @see domain/Chat/src/Http/Controllers/ChatController.php:32
* @route '/chats/{conversation}'
*/
chatForm.get = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: chat.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::chat
* @see domain/Chat/src/Http/Controllers/ChatController.php:32
* @route '/chats/{conversation}'
*/
chatForm.head = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: chat.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

chat.form = chatForm

/**
* @see \Domain\Chat\Http\Controllers\ChatController::terminal
* @see domain/Chat/src/Http/Controllers/ChatController.php:37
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
* @see domain/Chat/src/Http/Controllers/ChatController.php:37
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
* @see domain/Chat/src/Http/Controllers/ChatController.php:37
* @route '/chats/{conversation}/agents/{agent}/terminal'
*/
terminal.get = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: terminal.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::terminal
* @see domain/Chat/src/Http/Controllers/ChatController.php:37
* @route '/chats/{conversation}/agents/{agent}/terminal'
*/
terminal.head = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: terminal.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::terminal
* @see domain/Chat/src/Http/Controllers/ChatController.php:37
* @route '/chats/{conversation}/agents/{agent}/terminal'
*/
const terminalForm = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: terminal.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::terminal
* @see domain/Chat/src/Http/Controllers/ChatController.php:37
* @route '/chats/{conversation}/agents/{agent}/terminal'
*/
terminalForm.get = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: terminal.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::terminal
* @see domain/Chat/src/Http/Controllers/ChatController.php:37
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
* @see domain/Chat/src/Http/Controllers/ChatController.php:42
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
* @see domain/Chat/src/Http/Controllers/ChatController.php:42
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
* @see domain/Chat/src/Http/Controllers/ChatController.php:42
* @route '/chats/{conversation}/agents/{agent}/activity'
*/
activity.get = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: activity.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::activity
* @see domain/Chat/src/Http/Controllers/ChatController.php:42
* @route '/chats/{conversation}/agents/{agent}/activity'
*/
activity.head = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: activity.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::activity
* @see domain/Chat/src/Http/Controllers/ChatController.php:42
* @route '/chats/{conversation}/agents/{agent}/activity'
*/
const activityForm = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: activity.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::activity
* @see domain/Chat/src/Http/Controllers/ChatController.php:42
* @route '/chats/{conversation}/agents/{agent}/activity'
*/
activityForm.get = (args: { conversation: string | number, agent: string | number } | [conversation: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: activity.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::activity
* @see domain/Chat/src/Http/Controllers/ChatController.php:42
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

const ChatController = { index, newMethod, chat, terminal, activity, new: newMethod }

export default ChatController