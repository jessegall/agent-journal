import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../wayfinder'
import chats from './chats'
import menus from './menus'
import client992f46 from './client'
import run from './run'
/**
* @see \Domain\Terminals\Http\Controllers\StartTerminalSessionController::__invoke
* @route '/terminal/sessions'
*/
export const sessions = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sessions.url(options),
    method: 'post',
})

sessions.definition = {
    methods: ["post"],
    url: '/terminal/sessions',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\StartTerminalSessionController::__invoke
* @route '/terminal/sessions'
*/
sessions.url = (options?: RouteQueryOptions) => {
    return sessions.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\StartTerminalSessionController::__invoke
* @route '/terminal/sessions'
*/
sessions.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sessions.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientCommitController::__invoke
* @route '/terminal/client'
*/
export const client = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: client.url(options),
    method: 'get',
})

client.definition = {
    methods: ["get","head"],
    url: '/terminal/client',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientCommitController::__invoke
* @route '/terminal/client'
*/
client.url = (options?: RouteQueryOptions) => {
    return client.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientCommitController::__invoke
* @route '/terminal/client'
*/
client.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: client.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowClientCommitController::__invoke
* @route '/terminal/client'
*/
client.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: client.url(options),
    method: 'head',
})

/**
* @see \Domain\Terminals\Http\Controllers\WakeTerminalDriverController::__invoke
* @route '/hooks/journal/wake'
*/
export const wake = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: wake.url(options),
    method: 'post',
})

wake.definition = {
    methods: ["post"],
    url: '/hooks/journal/wake',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\WakeTerminalDriverController::__invoke
* @route '/hooks/journal/wake'
*/
wake.url = (options?: RouteQueryOptions) => {
    return wake.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\WakeTerminalDriverController::__invoke
* @route '/hooks/journal/wake'
*/
wake.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: wake.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\TakeTerminalProcessWorkController::__invoke
* @route '/hooks/journal/processes'
*/
export const processes = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: processes.url(options),
    method: 'post',
})

processes.definition = {
    methods: ["post"],
    url: '/hooks/journal/processes',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\TakeTerminalProcessWorkController::__invoke
* @route '/hooks/journal/processes'
*/
processes.url = (options?: RouteQueryOptions) => {
    return processes.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\TakeTerminalProcessWorkController::__invoke
* @route '/hooks/journal/processes'
*/
processes.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: processes.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\TakeWaitingSubagentsController::__invoke
* @route '/hooks/journal/terminal-subagents'
*/
export const subagents = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: subagents.url(options),
    method: 'post',
})

subagents.definition = {
    methods: ["post"],
    url: '/hooks/journal/terminal-subagents',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\TakeWaitingSubagentsController::__invoke
* @route '/hooks/journal/terminal-subagents'
*/
subagents.url = (options?: RouteQueryOptions) => {
    return subagents.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\TakeWaitingSubagentsController::__invoke
* @route '/hooks/journal/terminal-subagents'
*/
subagents.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: subagents.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\SweepTerminalCommandsController::__invoke
* @route '/hooks/journal/terminal-commands'
*/
export const commands = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: commands.url(options),
    method: 'post',
})

commands.definition = {
    methods: ["post"],
    url: '/hooks/journal/terminal-commands',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\SweepTerminalCommandsController::__invoke
* @route '/hooks/journal/terminal-commands'
*/
commands.url = (options?: RouteQueryOptions) => {
    return commands.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\SweepTerminalCommandsController::__invoke
* @route '/hooks/journal/terminal-commands'
*/
commands.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: commands.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\TakeSubagentLoginController::__invoke
* @route '/terminal/sessions/login'
*/
export const login = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: login.url(options),
    method: 'post',
})

login.definition = {
    methods: ["post"],
    url: '/terminal/sessions/login',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\TakeSubagentLoginController::__invoke
* @route '/terminal/sessions/login'
*/
login.url = (options?: RouteQueryOptions) => {
    return login.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\TakeSubagentLoginController::__invoke
* @route '/terminal/sessions/login'
*/
login.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: login.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowContextWindowController::__invoke
* @route '/terminal/sessions/context-window'
*/
export const context_window = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: context_window.url(options),
    method: 'post',
})

context_window.definition = {
    methods: ["post"],
    url: '/terminal/sessions/context-window',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowContextWindowController::__invoke
* @route '/terminal/sessions/context-window'
*/
context_window.url = (options?: RouteQueryOptions) => {
    return context_window.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowContextWindowController::__invoke
* @route '/terminal/sessions/context-window'
*/
context_window.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: context_window.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\SignTerminalChatController::__invoke
* @route '/terminal/sessions/sign'
*/
export const sign = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sign.url(options),
    method: 'post',
})

sign.definition = {
    methods: ["post"],
    url: '/terminal/sessions/sign',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\SignTerminalChatController::__invoke
* @route '/terminal/sessions/sign'
*/
sign.url = (options?: RouteQueryOptions) => {
    return sign.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\SignTerminalChatController::__invoke
* @route '/terminal/sessions/sign'
*/
sign.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sign.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\EndTerminalChatController::__invoke
* @route '/terminal/sessions/end'
*/
export const end = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: end.url(options),
    method: 'post',
})

end.definition = {
    methods: ["post"],
    url: '/terminal/sessions/end',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\EndTerminalChatController::__invoke
* @route '/terminal/sessions/end'
*/
end.url = (options?: RouteQueryOptions) => {
    return end.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\EndTerminalChatController::__invoke
* @route '/terminal/sessions/end'
*/
end.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: end.url(options),
    method: 'post',
})

const terminals = {
    sessions: Object.assign(sessions, sessions),
    chats: Object.assign(chats, chats),
    menus: Object.assign(menus, menus),
    client: Object.assign(client, client992f46),
    wake: Object.assign(wake, wake),
    processes: Object.assign(processes, processes),
    subagents: Object.assign(subagents, subagents),
    commands: Object.assign(commands, commands),
    login: Object.assign(login, login),
    context_window: Object.assign(context_window, context_window),
    sign: Object.assign(sign, sign),
    run: Object.assign(run, run),
    end: Object.assign(end, end),
}

export default terminals