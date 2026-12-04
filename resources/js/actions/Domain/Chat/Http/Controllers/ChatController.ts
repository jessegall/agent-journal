import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:23
* @route '/chat'
*/
export const home = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: home.url(options),
    method: 'get',
})

home.definition = {
    methods: ["get","head"],
    url: '/chat',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:23
* @route '/chat'
*/
home.url = (options?: RouteQueryOptions) => {
    return home.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:23
* @route '/chat'
*/
home.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: home.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:23
* @route '/chat'
*/
home.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: home.url(options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:23
* @route '/chat'
*/
const homeForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: home.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:23
* @route '/chat'
*/
homeForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: home.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:23
* @route '/chat'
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
* @see domain/Chat/src/Http/Controllers/ChatController.php:34
* @route '/chat/new'
*/
export const newChat = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: newChat.url(options),
    method: 'get',
})

newChat.definition = {
    methods: ["get","head"],
    url: '/chat/new',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:34
* @route '/chat/new'
*/
newChat.url = (options?: RouteQueryOptions) => {
    return newChat.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:34
* @route '/chat/new'
*/
newChat.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: newChat.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:34
* @route '/chat/new'
*/
newChat.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: newChat.url(options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:34
* @route '/chat/new'
*/
const newChatForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newChat.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:34
* @route '/chat/new'
*/
newChatForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newChat.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:34
* @route '/chat/new'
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
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chat/{conversation}'
*/
const conversationcc4e93483eddbccb6e7b926afdc341bf = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: conversationcc4e93483eddbccb6e7b926afdc341bf.url(args, options),
    method: 'get',
})

conversationcc4e93483eddbccb6e7b926afdc341bf.definition = {
    methods: ["get","head"],
    url: '/chat/{conversation}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chat/{conversation}'
*/
conversationcc4e93483eddbccb6e7b926afdc341bf.url = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return conversationcc4e93483eddbccb6e7b926afdc341bf.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chat/{conversation}'
*/
conversationcc4e93483eddbccb6e7b926afdc341bf.get = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: conversationcc4e93483eddbccb6e7b926afdc341bf.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chat/{conversation}'
*/
conversationcc4e93483eddbccb6e7b926afdc341bf.head = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: conversationcc4e93483eddbccb6e7b926afdc341bf.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chat/{conversation}'
*/
const conversationcc4e93483eddbccb6e7b926afdc341bfForm = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: conversationcc4e93483eddbccb6e7b926afdc341bf.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chat/{conversation}'
*/
conversationcc4e93483eddbccb6e7b926afdc341bfForm.get = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: conversationcc4e93483eddbccb6e7b926afdc341bf.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chat/{conversation}'
*/
conversationcc4e93483eddbccb6e7b926afdc341bfForm.head = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: conversationcc4e93483eddbccb6e7b926afdc341bf.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

conversationcc4e93483eddbccb6e7b926afdc341bf.form = conversationcc4e93483eddbccb6e7b926afdc341bfForm
/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chat/{conversation}/agents/{agent}/{beside}'
*/
const conversation15519f424fea7b7be0f0b60d785ad7b7 = (args: { conversation: string | number, agent: string | number, beside: string | number } | [conversation: string | number, agent: string | number, beside: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: conversation15519f424fea7b7be0f0b60d785ad7b7.url(args, options),
    method: 'get',
})

conversation15519f424fea7b7be0f0b60d785ad7b7.definition = {
    methods: ["get","head"],
    url: '/chat/{conversation}/agents/{agent}/{beside}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chat/{conversation}/agents/{agent}/{beside}'
*/
conversation15519f424fea7b7be0f0b60d785ad7b7.url = (args: { conversation: string | number, agent: string | number, beside: string | number } | [conversation: string | number, agent: string | number, beside: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            conversation: args[0],
            agent: args[1],
            beside: args[2],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        conversation: args.conversation,
        agent: args.agent,
        beside: args.beside,
    }

    return conversation15519f424fea7b7be0f0b60d785ad7b7.definition.url
            .replace('{conversation}', parsedArgs.conversation.toString())
            .replace('{agent}', parsedArgs.agent.toString())
            .replace('{beside}', parsedArgs.beside.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chat/{conversation}/agents/{agent}/{beside}'
*/
conversation15519f424fea7b7be0f0b60d785ad7b7.get = (args: { conversation: string | number, agent: string | number, beside: string | number } | [conversation: string | number, agent: string | number, beside: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: conversation15519f424fea7b7be0f0b60d785ad7b7.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chat/{conversation}/agents/{agent}/{beside}'
*/
conversation15519f424fea7b7be0f0b60d785ad7b7.head = (args: { conversation: string | number, agent: string | number, beside: string | number } | [conversation: string | number, agent: string | number, beside: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: conversation15519f424fea7b7be0f0b60d785ad7b7.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chat/{conversation}/agents/{agent}/{beside}'
*/
const conversation15519f424fea7b7be0f0b60d785ad7b7Form = (args: { conversation: string | number, agent: string | number, beside: string | number } | [conversation: string | number, agent: string | number, beside: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: conversation15519f424fea7b7be0f0b60d785ad7b7.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chat/{conversation}/agents/{agent}/{beside}'
*/
conversation15519f424fea7b7be0f0b60d785ad7b7Form.get = (args: { conversation: string | number, agent: string | number, beside: string | number } | [conversation: string | number, agent: string | number, beside: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: conversation15519f424fea7b7be0f0b60d785ad7b7.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:39
* @route '/chat/{conversation}/agents/{agent}/{beside}'
*/
conversation15519f424fea7b7be0f0b60d785ad7b7Form.head = (args: { conversation: string | number, agent: string | number, beside: string | number } | [conversation: string | number, agent: string | number, beside: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: conversation15519f424fea7b7be0f0b60d785ad7b7.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

conversation15519f424fea7b7be0f0b60d785ad7b7.form = conversation15519f424fea7b7be0f0b60d785ad7b7Form

/**
* Multiple routes resolve to \Domain\Chat\Http\Controllers\ChatController::conversation, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `conversation['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
export const conversation = {
    '/chat/{conversation}': conversationcc4e93483eddbccb6e7b926afdc341bf,
    '/chat/{conversation}/agents/{agent}/{beside}': conversation15519f424fea7b7be0f0b60d785ad7b7,
}

const ChatController = { home, newChat, conversation }

export default ChatController