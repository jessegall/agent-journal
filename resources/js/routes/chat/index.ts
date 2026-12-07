import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
import scriptEditor from './script-editor'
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
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:27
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
* @see domain/Chat/src/Http/Controllers/ChatController.php:27
* @route '/chats/new'
*/
newChat.url = (options?: RouteQueryOptions) => {
    return newChat.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:27
* @route '/chats/new'
*/
newChat.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: newChat.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:27
* @route '/chats/new'
*/
newChat.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: newChat.url(options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:27
* @route '/chats/new'
*/
const newChatForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newChat.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:27
* @route '/chats/new'
*/
newChatForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newChat.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::newChat
* @see domain/Chat/src/Http/Controllers/ChatController.php:27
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
* @see \Domain\Chat\Http\Controllers\ChatController::show
* @see domain/Chat/src/Http/Controllers/ChatController.php:32
* @route '/chats/{chat}'
*/
export const show = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/chats/{chat}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\ChatController::show
* @see domain/Chat/src/Http/Controllers/ChatController.php:32
* @route '/chats/{chat}'
*/
show.url = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return show.definition.url
            .replace('{chat}', parsedArgs.chat.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatController::show
* @see domain/Chat/src/Http/Controllers/ChatController.php:32
* @route '/chats/{chat}'
*/
show.get = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::show
* @see domain/Chat/src/Http/Controllers/ChatController.php:32
* @route '/chats/{chat}'
*/
show.head = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::show
* @see domain/Chat/src/Http/Controllers/ChatController.php:32
* @route '/chats/{chat}'
*/
const showForm = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::show
* @see domain/Chat/src/Http/Controllers/ChatController.php:32
* @route '/chats/{chat}'
*/
showForm.get = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::show
* @see domain/Chat/src/Http/Controllers/ChatController.php:32
* @route '/chats/{chat}'
*/
showForm.head = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \Domain\Chat\Http\Controllers\ChatController::agentTerminal
* @see domain/Chat/src/Http/Controllers/ChatController.php:37
* @route '/chats/{chat}/agents/{agent}/terminal'
*/
export const agentTerminal = (args: { chat: string | number, agent: string | number } | [chat: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: agentTerminal.url(args, options),
    method: 'get',
})

agentTerminal.definition = {
    methods: ["get","head"],
    url: '/chats/{chat}/agents/{agent}/terminal',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\ChatController::agentTerminal
* @see domain/Chat/src/Http/Controllers/ChatController.php:37
* @route '/chats/{chat}/agents/{agent}/terminal'
*/
agentTerminal.url = (args: { chat: string | number, agent: string | number } | [chat: string | number, agent: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            chat: args[0],
            agent: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        chat: args.chat,
        agent: args.agent,
    }

    return agentTerminal.definition.url
            .replace('{chat}', parsedArgs.chat.toString())
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatController::agentTerminal
* @see domain/Chat/src/Http/Controllers/ChatController.php:37
* @route '/chats/{chat}/agents/{agent}/terminal'
*/
agentTerminal.get = (args: { chat: string | number, agent: string | number } | [chat: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: agentTerminal.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::agentTerminal
* @see domain/Chat/src/Http/Controllers/ChatController.php:37
* @route '/chats/{chat}/agents/{agent}/terminal'
*/
agentTerminal.head = (args: { chat: string | number, agent: string | number } | [chat: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: agentTerminal.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::agentTerminal
* @see domain/Chat/src/Http/Controllers/ChatController.php:37
* @route '/chats/{chat}/agents/{agent}/terminal'
*/
const agentTerminalForm = (args: { chat: string | number, agent: string | number } | [chat: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: agentTerminal.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::agentTerminal
* @see domain/Chat/src/Http/Controllers/ChatController.php:37
* @route '/chats/{chat}/agents/{agent}/terminal'
*/
agentTerminalForm.get = (args: { chat: string | number, agent: string | number } | [chat: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: agentTerminal.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::agentTerminal
* @see domain/Chat/src/Http/Controllers/ChatController.php:37
* @route '/chats/{chat}/agents/{agent}/terminal'
*/
agentTerminalForm.head = (args: { chat: string | number, agent: string | number } | [chat: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: agentTerminal.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

agentTerminal.form = agentTerminalForm

/**
* @see \Domain\Chat\Http\Controllers\ChatController::agentActivity
* @see domain/Chat/src/Http/Controllers/ChatController.php:42
* @route '/chats/{chat}/agents/{agent}/activity'
*/
export const agentActivity = (args: { chat: string | number, agent: string | number } | [chat: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: agentActivity.url(args, options),
    method: 'get',
})

agentActivity.definition = {
    methods: ["get","head"],
    url: '/chats/{chat}/agents/{agent}/activity',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\ChatController::agentActivity
* @see domain/Chat/src/Http/Controllers/ChatController.php:42
* @route '/chats/{chat}/agents/{agent}/activity'
*/
agentActivity.url = (args: { chat: string | number, agent: string | number } | [chat: string | number, agent: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            chat: args[0],
            agent: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        chat: args.chat,
        agent: args.agent,
    }

    return agentActivity.definition.url
            .replace('{chat}', parsedArgs.chat.toString())
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChatController::agentActivity
* @see domain/Chat/src/Http/Controllers/ChatController.php:42
* @route '/chats/{chat}/agents/{agent}/activity'
*/
agentActivity.get = (args: { chat: string | number, agent: string | number } | [chat: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: agentActivity.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::agentActivity
* @see domain/Chat/src/Http/Controllers/ChatController.php:42
* @route '/chats/{chat}/agents/{agent}/activity'
*/
agentActivity.head = (args: { chat: string | number, agent: string | number } | [chat: string | number, agent: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: agentActivity.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::agentActivity
* @see domain/Chat/src/Http/Controllers/ChatController.php:42
* @route '/chats/{chat}/agents/{agent}/activity'
*/
const agentActivityForm = (args: { chat: string | number, agent: string | number } | [chat: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: agentActivity.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::agentActivity
* @see domain/Chat/src/Http/Controllers/ChatController.php:42
* @route '/chats/{chat}/agents/{agent}/activity'
*/
agentActivityForm.get = (args: { chat: string | number, agent: string | number } | [chat: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: agentActivity.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ChatController::agentActivity
* @see domain/Chat/src/Http/Controllers/ChatController.php:42
* @route '/chats/{chat}/agents/{agent}/activity'
*/
agentActivityForm.head = (args: { chat: string | number, agent: string | number } | [chat: string | number, agent: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: agentActivity.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

agentActivity.form = agentActivityForm

/**
* @see \Domain\Chat\Http\Controllers\SendMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/SendMessageController.php:22
* @route '/chat/messages'
*/
export const send = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send.url(options),
    method: 'post',
})

send.definition = {
    methods: ["post"],
    url: '/chat/messages',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\SendMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/SendMessageController.php:22
* @route '/chat/messages'
*/
send.url = (options?: RouteQueryOptions) => {
    return send.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\SendMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/SendMessageController.php:22
* @route '/chat/messages'
*/
send.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\SendMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/SendMessageController.php:22
* @route '/chat/messages'
*/
const sendForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: send.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\SendMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/SendMessageController.php:22
* @route '/chat/messages'
*/
sendForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: send.url(options),
    method: 'post',
})

send.form = sendForm

/**
* @see \Domain\Chat\Http\Controllers\StartAgentChatController::__invoke
* @see domain/Chat/src/Http/Controllers/StartAgentChatController.php:21
* @route '/chat/agents'
*/
export const startAgent = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: startAgent.url(options),
    method: 'post',
})

startAgent.definition = {
    methods: ["post"],
    url: '/chat/agents',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\StartAgentChatController::__invoke
* @see domain/Chat/src/Http/Controllers/StartAgentChatController.php:21
* @route '/chat/agents'
*/
startAgent.url = (options?: RouteQueryOptions) => {
    return startAgent.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\StartAgentChatController::__invoke
* @see domain/Chat/src/Http/Controllers/StartAgentChatController.php:21
* @route '/chat/agents'
*/
startAgent.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: startAgent.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\StartAgentChatController::__invoke
* @see domain/Chat/src/Http/Controllers/StartAgentChatController.php:21
* @route '/chat/agents'
*/
const startAgentForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: startAgent.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\StartAgentChatController::__invoke
* @see domain/Chat/src/Http/Controllers/StartAgentChatController.php:21
* @route '/chat/agents'
*/
startAgentForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: startAgent.url(options),
    method: 'post',
})

startAgent.form = startAgentForm

/**
* @see \Domain\Chat\Http\Controllers\ChangeAgentProjectsController::__invoke
* @see domain/Chat/src/Http/Controllers/ChangeAgentProjectsController.php:17
* @route '/chat/agents/{agent}/projects'
*/
export const changeProjects = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: changeProjects.url(args, options),
    method: 'post',
})

changeProjects.definition = {
    methods: ["post"],
    url: '/chat/agents/{agent}/projects',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\ChangeAgentProjectsController::__invoke
* @see domain/Chat/src/Http/Controllers/ChangeAgentProjectsController.php:17
* @route '/chat/agents/{agent}/projects'
*/
changeProjects.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { agent: args }
    }

    if (Array.isArray(args)) {
        args = {
            agent: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        agent: args.agent,
    }

    return changeProjects.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChangeAgentProjectsController::__invoke
* @see domain/Chat/src/Http/Controllers/ChangeAgentProjectsController.php:17
* @route '/chat/agents/{agent}/projects'
*/
changeProjects.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: changeProjects.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ChangeAgentProjectsController::__invoke
* @see domain/Chat/src/Http/Controllers/ChangeAgentProjectsController.php:17
* @route '/chat/agents/{agent}/projects'
*/
const changeProjectsForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: changeProjects.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ChangeAgentProjectsController::__invoke
* @see domain/Chat/src/Http/Controllers/ChangeAgentProjectsController.php:17
* @route '/chat/agents/{agent}/projects'
*/
changeProjectsForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: changeProjects.url(args, options),
    method: 'post',
})

changeProjects.form = changeProjectsForm

/**
* @see \Domain\Chat\Http\Controllers\ReadShownController::__invoke
* @see domain/Chat/src/Http/Controllers/ReadShownController.php:20
* @route '/chat/messages/read'
*/
export const read = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: read.url(options),
    method: 'post',
})

read.definition = {
    methods: ["post"],
    url: '/chat/messages/read',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\ReadShownController::__invoke
* @see domain/Chat/src/Http/Controllers/ReadShownController.php:20
* @route '/chat/messages/read'
*/
read.url = (options?: RouteQueryOptions) => {
    return read.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ReadShownController::__invoke
* @see domain/Chat/src/Http/Controllers/ReadShownController.php:20
* @route '/chat/messages/read'
*/
read.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: read.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ReadShownController::__invoke
* @see domain/Chat/src/Http/Controllers/ReadShownController.php:20
* @route '/chat/messages/read'
*/
const readForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: read.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ReadShownController::__invoke
* @see domain/Chat/src/Http/Controllers/ReadShownController.php:20
* @route '/chat/messages/read'
*/
readForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: read.url(options),
    method: 'post',
})

read.form = readForm

/**
* @see \Domain\Chat\Http\Controllers\ReactToMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/ReactToMessageController.php:20
* @route '/chat/messages/react'
*/
export const react = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: react.url(options),
    method: 'post',
})

react.definition = {
    methods: ["post"],
    url: '/chat/messages/react',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\ReactToMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/ReactToMessageController.php:20
* @route '/chat/messages/react'
*/
react.url = (options?: RouteQueryOptions) => {
    return react.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ReactToMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/ReactToMessageController.php:20
* @route '/chat/messages/react'
*/
react.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: react.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ReactToMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/ReactToMessageController.php:20
* @route '/chat/messages/react'
*/
const reactForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: react.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ReactToMessageController::__invoke
* @see domain/Chat/src/Http/Controllers/ReactToMessageController.php:20
* @route '/chat/messages/react'
*/
reactForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: react.url(options),
    method: 'post',
})

react.form = reactForm

/**
* @see \Domain\Chat\Http\Controllers\SetAgentDispatchController::__invoke
* @see domain/Chat/src/Http/Controllers/SetAgentDispatchController.php:20
* @route '/chat/agents/dispatch'
*/
export const agentDispatch = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: agentDispatch.url(options),
    method: 'post',
})

agentDispatch.definition = {
    methods: ["post"],
    url: '/chat/agents/dispatch',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\SetAgentDispatchController::__invoke
* @see domain/Chat/src/Http/Controllers/SetAgentDispatchController.php:20
* @route '/chat/agents/dispatch'
*/
agentDispatch.url = (options?: RouteQueryOptions) => {
    return agentDispatch.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\SetAgentDispatchController::__invoke
* @see domain/Chat/src/Http/Controllers/SetAgentDispatchController.php:20
* @route '/chat/agents/dispatch'
*/
agentDispatch.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: agentDispatch.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\SetAgentDispatchController::__invoke
* @see domain/Chat/src/Http/Controllers/SetAgentDispatchController.php:20
* @route '/chat/agents/dispatch'
*/
const agentDispatchForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: agentDispatch.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\SetAgentDispatchController::__invoke
* @see domain/Chat/src/Http/Controllers/SetAgentDispatchController.php:20
* @route '/chat/agents/dispatch'
*/
agentDispatchForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: agentDispatch.url(options),
    method: 'post',
})

agentDispatch.form = agentDispatchForm

/**
* @see \Domain\Chat\Http\Controllers\AnswerQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerQuestionController.php:20
* @route '/chat/questions/answer'
*/
export const replyToQuestion = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: replyToQuestion.url(options),
    method: 'post',
})

replyToQuestion.definition = {
    methods: ["post"],
    url: '/chat/questions/answer',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\AnswerQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerQuestionController.php:20
* @route '/chat/questions/answer'
*/
replyToQuestion.url = (options?: RouteQueryOptions) => {
    return replyToQuestion.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\AnswerQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerQuestionController.php:20
* @route '/chat/questions/answer'
*/
replyToQuestion.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: replyToQuestion.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\AnswerQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerQuestionController.php:20
* @route '/chat/questions/answer'
*/
const replyToQuestionForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: replyToQuestion.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\AnswerQuestionController::__invoke
* @see domain/Chat/src/Http/Controllers/AnswerQuestionController.php:20
* @route '/chat/questions/answer'
*/
replyToQuestionForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: replyToQuestion.url(options),
    method: 'post',
})

replyToQuestion.form = replyToQuestionForm

/**
* @see \Domain\Chat\Http\Controllers\UndockController::__invoke
* @see domain/Chat/src/Http/Controllers/UndockController.php:21
* @route '/chat/dock/remove'
*/
export const undock = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: undock.url(options),
    method: 'post',
})

undock.definition = {
    methods: ["post"],
    url: '/chat/dock/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\UndockController::__invoke
* @see domain/Chat/src/Http/Controllers/UndockController.php:21
* @route '/chat/dock/remove'
*/
undock.url = (options?: RouteQueryOptions) => {
    return undock.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\UndockController::__invoke
* @see domain/Chat/src/Http/Controllers/UndockController.php:21
* @route '/chat/dock/remove'
*/
undock.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: undock.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\UndockController::__invoke
* @see domain/Chat/src/Http/Controllers/UndockController.php:21
* @route '/chat/dock/remove'
*/
const undockForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: undock.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\UndockController::__invoke
* @see domain/Chat/src/Http/Controllers/UndockController.php:21
* @route '/chat/dock/remove'
*/
undockForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: undock.url(options),
    method: 'post',
})

undock.form = undockForm

/**
* @see \Domain\Chat\Http\Controllers\Membership\CreateGroupChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CreateGroupChatController.php:25
* @route '/chat/chats'
*/
export const createGroup = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: createGroup.url(options),
    method: 'post',
})

createGroup.definition = {
    methods: ["post"],
    url: '/chat/chats',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\Membership\CreateGroupChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CreateGroupChatController.php:25
* @route '/chat/chats'
*/
createGroup.url = (options?: RouteQueryOptions) => {
    return createGroup.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\Membership\CreateGroupChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CreateGroupChatController.php:25
* @route '/chat/chats'
*/
createGroup.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: createGroup.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\CreateGroupChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CreateGroupChatController.php:25
* @route '/chat/chats'
*/
const createGroupForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: createGroup.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\CreateGroupChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CreateGroupChatController.php:25
* @route '/chat/chats'
*/
createGroupForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: createGroup.url(options),
    method: 'post',
})

createGroup.form = createGroupForm

/**
* @see \Domain\Chat\Http\Controllers\Membership\StartPairChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/StartPairChatController.php:26
* @route '/chat/chats/pair'
*/
export const startPair = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: startPair.url(options),
    method: 'post',
})

startPair.definition = {
    methods: ["post"],
    url: '/chat/chats/pair',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\Membership\StartPairChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/StartPairChatController.php:26
* @route '/chat/chats/pair'
*/
startPair.url = (options?: RouteQueryOptions) => {
    return startPair.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\Membership\StartPairChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/StartPairChatController.php:26
* @route '/chat/chats/pair'
*/
startPair.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: startPair.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\StartPairChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/StartPairChatController.php:26
* @route '/chat/chats/pair'
*/
const startPairForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: startPair.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\StartPairChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/StartPairChatController.php:26
* @route '/chat/chats/pair'
*/
startPairForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: startPair.url(options),
    method: 'post',
})

startPair.form = startPairForm

/**
* @see \Domain\Chat\Http\Controllers\Membership\AddParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/AddParticipantController.php:22
* @route '/chat/chats/members'
*/
export const addMember = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: addMember.url(options),
    method: 'post',
})

addMember.definition = {
    methods: ["post"],
    url: '/chat/chats/members',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\Membership\AddParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/AddParticipantController.php:22
* @route '/chat/chats/members'
*/
addMember.url = (options?: RouteQueryOptions) => {
    return addMember.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\Membership\AddParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/AddParticipantController.php:22
* @route '/chat/chats/members'
*/
addMember.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: addMember.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\AddParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/AddParticipantController.php:22
* @route '/chat/chats/members'
*/
const addMemberForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: addMember.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\AddParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/AddParticipantController.php:22
* @route '/chat/chats/members'
*/
addMemberForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: addMember.url(options),
    method: 'post',
})

addMember.form = addMemberForm

/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveParticipantController.php:22
* @route '/chat/chats/members/remove'
*/
export const removeMember = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: removeMember.url(options),
    method: 'post',
})

removeMember.definition = {
    methods: ["post"],
    url: '/chat/chats/members/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveParticipantController.php:22
* @route '/chat/chats/members/remove'
*/
removeMember.url = (options?: RouteQueryOptions) => {
    return removeMember.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveParticipantController.php:22
* @route '/chat/chats/members/remove'
*/
removeMember.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: removeMember.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveParticipantController.php:22
* @route '/chat/chats/members/remove'
*/
const removeMemberForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: removeMember.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveParticipantController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveParticipantController.php:22
* @route '/chat/chats/members/remove'
*/
removeMemberForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: removeMember.url(options),
    method: 'post',
})

removeMember.form = removeMemberForm

/**
* @see \Domain\Chat\Http\Controllers\Membership\TransferChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/TransferChatController.php:23
* @route '/chat/chats/transfer'
*/
export const transfer = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: transfer.url(options),
    method: 'post',
})

transfer.definition = {
    methods: ["post"],
    url: '/chat/chats/transfer',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\Membership\TransferChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/TransferChatController.php:23
* @route '/chat/chats/transfer'
*/
transfer.url = (options?: RouteQueryOptions) => {
    return transfer.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\Membership\TransferChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/TransferChatController.php:23
* @route '/chat/chats/transfer'
*/
transfer.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: transfer.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\TransferChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/TransferChatController.php:23
* @route '/chat/chats/transfer'
*/
const transferForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: transfer.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\TransferChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/TransferChatController.php:23
* @route '/chat/chats/transfer'
*/
transferForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: transfer.url(options),
    method: 'post',
})

transfer.form = transferForm

/**
* @see \Domain\Chat\Http\Controllers\Membership\LeaveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/LeaveChatController.php:22
* @route '/chat/chats/leave'
*/
export const leave = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: leave.url(options),
    method: 'post',
})

leave.definition = {
    methods: ["post"],
    url: '/chat/chats/leave',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\Membership\LeaveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/LeaveChatController.php:22
* @route '/chat/chats/leave'
*/
leave.url = (options?: RouteQueryOptions) => {
    return leave.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\Membership\LeaveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/LeaveChatController.php:22
* @route '/chat/chats/leave'
*/
leave.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: leave.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\LeaveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/LeaveChatController.php:22
* @route '/chat/chats/leave'
*/
const leaveForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: leave.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\LeaveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/LeaveChatController.php:22
* @route '/chat/chats/leave'
*/
leaveForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: leave.url(options),
    method: 'post',
})

leave.form = leaveForm

/**
* @see \Domain\Chat\Http\Controllers\Membership\CloseChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CloseChatController.php:25
* @route '/chat/chats/close'
*/
export const close = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: close.url(options),
    method: 'post',
})

close.definition = {
    methods: ["post"],
    url: '/chat/chats/close',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\Membership\CloseChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CloseChatController.php:25
* @route '/chat/chats/close'
*/
close.url = (options?: RouteQueryOptions) => {
    return close.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\Membership\CloseChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CloseChatController.php:25
* @route '/chat/chats/close'
*/
close.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: close.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\CloseChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CloseChatController.php:25
* @route '/chat/chats/close'
*/
const closeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: close.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\CloseChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/CloseChatController.php:25
* @route '/chat/chats/close'
*/
closeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: close.url(options),
    method: 'post',
})

close.form = closeForm

/**
* @see \Domain\Chat\Http\Controllers\RenameChatController::__invoke
* @see domain/Chat/src/Http/Controllers/RenameChatController.php:17
* @route '/chat/chats/{chat}/rename'
*/
export const rename = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: rename.url(args, options),
    method: 'post',
})

rename.definition = {
    methods: ["post"],
    url: '/chat/chats/{chat}/rename',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\RenameChatController::__invoke
* @see domain/Chat/src/Http/Controllers/RenameChatController.php:17
* @route '/chat/chats/{chat}/rename'
*/
rename.url = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return rename.definition.url
            .replace('{chat}', parsedArgs.chat.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\RenameChatController::__invoke
* @see domain/Chat/src/Http/Controllers/RenameChatController.php:17
* @route '/chat/chats/{chat}/rename'
*/
rename.post = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: rename.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\RenameChatController::__invoke
* @see domain/Chat/src/Http/Controllers/RenameChatController.php:17
* @route '/chat/chats/{chat}/rename'
*/
const renameForm = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: rename.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\RenameChatController::__invoke
* @see domain/Chat/src/Http/Controllers/RenameChatController.php:17
* @route '/chat/chats/{chat}/rename'
*/
renameForm.post = (args: { chat: string | number } | [chat: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: rename.url(args, options),
    method: 'post',
})

rename.form = renameForm

/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveChatController.php:17
* @route '/chat/chats/remove'
*/
export const remove = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: remove.url(options),
    method: 'post',
})

remove.definition = {
    methods: ["post"],
    url: '/chat/chats/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveChatController.php:17
* @route '/chat/chats/remove'
*/
remove.url = (options?: RouteQueryOptions) => {
    return remove.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveChatController.php:17
* @route '/chat/chats/remove'
*/
remove.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: remove.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveChatController.php:17
* @route '/chat/chats/remove'
*/
const removeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: remove.url(options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\Membership\RemoveChatController::__invoke
* @see domain/Chat/src/Http/Controllers/Membership/RemoveChatController.php:17
* @route '/chat/chats/remove'
*/
removeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: remove.url(options),
    method: 'post',
})

remove.form = removeForm

const chat = {
    index: Object.assign(index, index),
    newChat: Object.assign(newChat, newChat),
    show: Object.assign(show, show),
    agentTerminal: Object.assign(agentTerminal, agentTerminal),
    agentActivity: Object.assign(agentActivity, agentActivity),
    send: Object.assign(send, send),
    startAgent: Object.assign(startAgent, startAgent),
    changeProjects: Object.assign(changeProjects, changeProjects),
    read: Object.assign(read, read),
    react: Object.assign(react, react),
    agentDispatch: Object.assign(agentDispatch, agentDispatch),
    replyToQuestion: Object.assign(replyToQuestion, replyToQuestion),
    undock: Object.assign(undock, undock),
    createGroup: Object.assign(createGroup, createGroup),
    startPair: Object.assign(startPair, startPair),
    addMember: Object.assign(addMember, addMember),
    removeMember: Object.assign(removeMember, removeMember),
    transfer: Object.assign(transfer, transfer),
    leave: Object.assign(leave, leave),
    close: Object.assign(close, close),
    rename: Object.assign(rename, rename),
    remove: Object.assign(remove, remove),
    scriptEditor: Object.assign(scriptEditor, scriptEditor),
}

export default chat