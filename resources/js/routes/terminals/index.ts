import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
import chats from './chats'
import startsA858d2 from './starts'
import menus from './menus'
import client992f46 from './client'
import run from './run'
/**
* @see \Domain\Terminals\Http\Controllers\ShowFilesProgramController::__invoke
* @route '/terminal/files-program/{system}'
*/
export const files_program = (args: { system: string | number } | [system: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: files_program.url(args, options),
    method: 'get',
})

files_program.definition = {
    methods: ["get","head"],
    url: '/terminal/files-program/{system}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowFilesProgramController::__invoke
* @route '/terminal/files-program/{system}'
*/
files_program.url = (args: { system: string | number } | [system: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { system: args }
    }

    if (Array.isArray(args)) {
        args = {
            system: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        system: args.system,
    }

    return files_program.definition.url
            .replace('{system}', parsedArgs.system.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowFilesProgramController::__invoke
* @route '/terminal/files-program/{system}'
*/
files_program.get = (args: { system: string | number } | [system: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: files_program.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowFilesProgramController::__invoke
* @route '/terminal/files-program/{system}'
*/
files_program.head = (args: { system: string | number } | [system: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: files_program.url(args, options),
    method: 'head',
})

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
* @see \Domain\Terminals\Http\Controllers\ReportMissingProgramsController::__invoke
* @route '/terminal/programs-missing'
*/
export const programs_missing = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: programs_missing.url(options),
    method: 'post',
})

programs_missing.definition = {
    methods: ["post"],
    url: '/terminal/programs-missing',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\ReportMissingProgramsController::__invoke
* @route '/terminal/programs-missing'
*/
programs_missing.url = (options?: RouteQueryOptions) => {
    return programs_missing.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ReportMissingProgramsController::__invoke
* @route '/terminal/programs-missing'
*/
programs_missing.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: programs_missing.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\ListWaitingStartsController::__invoke
* @route '/terminal/starts'
*/
export const starts = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: starts.url(options),
    method: 'post',
})

starts.definition = {
    methods: ["post"],
    url: '/terminal/starts',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\ListWaitingStartsController::__invoke
* @route '/terminal/starts'
*/
starts.url = (options?: RouteQueryOptions) => {
    return starts.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ListWaitingStartsController::__invoke
* @route '/terminal/starts'
*/
starts.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: starts.url(options),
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
* @see \Domain\Terminals\Http\Controllers\TakeWaitingAgentsController::__invoke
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
* @see \Domain\Terminals\Http\Controllers\TakeWaitingAgentsController::__invoke
* @route '/hooks/journal/terminal-subagents'
*/
subagents.url = (options?: RouteQueryOptions) => {
    return subagents.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\TakeWaitingAgentsController::__invoke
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
* @see \Domain\Terminals\Http\Controllers\TakeAgentLoginController::__invoke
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
* @see \Domain\Terminals\Http\Controllers\TakeAgentLoginController::__invoke
* @route '/terminal/sessions/login'
*/
login.url = (options?: RouteQueryOptions) => {
    return login.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\TakeAgentLoginController::__invoke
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
* @see \Domain\Terminals\Http\Controllers\RecordBusyTurnController::__invoke
* @route '/terminal/sessions/busy-turn'
*/
export const busy_turn = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: busy_turn.url(options),
    method: 'post',
})

busy_turn.definition = {
    methods: ["post"],
    url: '/terminal/sessions/busy-turn',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\RecordBusyTurnController::__invoke
* @route '/terminal/sessions/busy-turn'
*/
busy_turn.url = (options?: RouteQueryOptions) => {
    return busy_turn.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\RecordBusyTurnController::__invoke
* @route '/terminal/sessions/busy-turn'
*/
busy_turn.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: busy_turn.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\RecordRemadeCopyController::__invoke
* @route '/terminal/sessions/copy'
*/
export const copy = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: copy.url(options),
    method: 'post',
})

copy.definition = {
    methods: ["post"],
    url: '/terminal/sessions/copy',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\RecordRemadeCopyController::__invoke
* @route '/terminal/sessions/copy'
*/
copy.url = (options?: RouteQueryOptions) => {
    return copy.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\RecordRemadeCopyController::__invoke
* @route '/terminal/sessions/copy'
*/
copy.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: copy.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\NoteOwnFlagsController::__invoke
* @route '/terminal/sessions/flags'
*/
export const flags = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: flags.url(options),
    method: 'post',
})

flags.definition = {
    methods: ["post"],
    url: '/terminal/sessions/flags',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\NoteOwnFlagsController::__invoke
* @route '/terminal/sessions/flags'
*/
flags.url = (options?: RouteQueryOptions) => {
    return flags.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\NoteOwnFlagsController::__invoke
* @route '/terminal/sessions/flags'
*/
flags.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: flags.url(options),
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
    files_program: Object.assign(files_program, files_program),
    sessions: Object.assign(sessions, sessions),
    programs_missing: Object.assign(programs_missing, programs_missing),
    chats: Object.assign(chats, chats),
    starts: Object.assign(starts, startsA858d2),
    menus: Object.assign(menus, menus),
    client: Object.assign(client, client992f46),
    processes: Object.assign(processes, processes),
    subagents: Object.assign(subagents, subagents),
    commands: Object.assign(commands, commands),
    login: Object.assign(login, login),
    context_window: Object.assign(context_window, context_window),
    busy_turn: Object.assign(busy_turn, busy_turn),
    copy: Object.assign(copy, copy),
    flags: Object.assign(flags, flags),
    sign: Object.assign(sign, sign),
    run: Object.assign(run, run),
    end: Object.assign(end, end),
}

export default terminals