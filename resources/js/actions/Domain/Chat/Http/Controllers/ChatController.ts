import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:41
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
* @see domain/Chat/src/Http/Controllers/ChatController.php:41
* @route '/chat'
*/
home.url = (options?: RouteQueryOptions) => {
    return home.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:41
* @route '/chat'
*/
home.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: home.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:41
* @route '/chat'
*/
home.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: home.url(options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:41
* @route '/chat'
*/
const homeForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: home.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:41
* @route '/chat'
*/
homeForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: home.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::home
* @see domain/Chat/src/Http/Controllers/ChatController.php:41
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
* @see domain/Chat/src/Http/Controllers/ChatController.php:55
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
* @see domain/Chat/src/Http/Controllers/ChatController.php:55
* @route '/chat/new'
*/
newChat.url = (options?: RouteQueryOptions) => {
    return newChat.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:55
* @route '/chat/new'
*/
newChat.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: newChat.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:55
* @route '/chat/new'
*/
newChat.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: newChat.url(options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:55
* @route '/chat/new'
*/
const newChatForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newChat.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:55
* @route '/chat/new'
*/
newChatForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newChat.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:55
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
* @see domain/Chat/src/Http/Controllers/ChatController.php:60
* @route '/chat/{conversation}'
*/
export const conversation = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: conversation.url(args, options),
    method: 'get',
})

conversation.definition = {
    methods: ["get","head"],
    url: '/chat/{conversation}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:60
* @route '/chat/{conversation}'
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
* @see domain/Chat/src/Http/Controllers/ChatController.php:60
* @route '/chat/{conversation}'
*/
conversation.get = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: conversation.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:60
* @route '/chat/{conversation}'
*/
conversation.head = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: conversation.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:60
* @route '/chat/{conversation}'
*/
const conversationForm = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: conversation.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:60
* @route '/chat/{conversation}'
*/
conversationForm.get = (args: { conversation: string | number } | [conversation: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: conversation.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::conversation
* @see domain/Chat/src/Http/Controllers/ChatController.php:60
* @route '/chat/{conversation}'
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

const ChatController = { home, newChat, conversation }

export default ChatController