import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ChooseStartMenuController::__invoke
* @route '/terminal/menus/v1/start'
*/
export const choose = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: choose.url(options),
    method: 'post',
})

choose.definition = {
    methods: ["post"],
    url: '/terminal/menus/v1/start',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\ChooseStartMenuController::__invoke
* @route '/terminal/menus/v1/start'
*/
choose.url = (options?: RouteQueryOptions) => {
    return choose.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ChooseStartMenuController::__invoke
* @route '/terminal/menus/v1/start'
*/
choose.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: choose.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowStartMenuController::__invoke
* @route '/terminal/menus/v1/start'
*/
export const start = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: start.url(options),
    method: 'get',
})

start.definition = {
    methods: ["get","head"],
    url: '/terminal/menus/v1/start',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowStartMenuController::__invoke
* @route '/terminal/menus/v1/start'
*/
start.url = (options?: RouteQueryOptions) => {
    return start.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowStartMenuController::__invoke
* @route '/terminal/menus/v1/start'
*/
start.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: start.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowStartMenuController::__invoke
* @route '/terminal/menus/v1/start'
*/
start.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: start.url(options),
    method: 'head',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalChatsMenuController::__invoke
* @route '/terminal/menus/v1/chats'
*/
export const chats = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: chats.url(options),
    method: 'get',
})

chats.definition = {
    methods: ["get","head"],
    url: '/terminal/menus/v1/chats',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalChatsMenuController::__invoke
* @route '/terminal/menus/v1/chats'
*/
chats.url = (options?: RouteQueryOptions) => {
    return chats.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalChatsMenuController::__invoke
* @route '/terminal/menus/v1/chats'
*/
chats.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: chats.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalChatsMenuController::__invoke
* @route '/terminal/menus/v1/chats'
*/
chats.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: chats.url(options),
    method: 'head',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowConnectionMenuController::__invoke
* @route '/terminal/menus/v1/connection'
*/
export const connection = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: connection.url(options),
    method: 'get',
})

connection.definition = {
    methods: ["get","head"],
    url: '/terminal/menus/v1/connection',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowConnectionMenuController::__invoke
* @route '/terminal/menus/v1/connection'
*/
connection.url = (options?: RouteQueryOptions) => {
    return connection.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowConnectionMenuController::__invoke
* @route '/terminal/menus/v1/connection'
*/
connection.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: connection.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowConnectionMenuController::__invoke
* @route '/terminal/menus/v1/connection'
*/
connection.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: connection.url(options),
    method: 'head',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowProjectFilesMenuController::__invoke
* @route '/terminal/menus/v1/project-files'
*/
export const projectFiles = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: projectFiles.url(options),
    method: 'get',
})

projectFiles.definition = {
    methods: ["get","head"],
    url: '/terminal/menus/v1/project-files',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowProjectFilesMenuController::__invoke
* @route '/terminal/menus/v1/project-files'
*/
projectFiles.url = (options?: RouteQueryOptions) => {
    return projectFiles.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowProjectFilesMenuController::__invoke
* @route '/terminal/menus/v1/project-files'
*/
projectFiles.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: projectFiles.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowProjectFilesMenuController::__invoke
* @route '/terminal/menus/v1/project-files'
*/
projectFiles.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: projectFiles.url(options),
    method: 'head',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTransferMenuController::__invoke
* @route '/terminal/menus/v1/transfers/{transfer}'
*/
export const transfer = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: transfer.url(args, options),
    method: 'get',
})

transfer.definition = {
    methods: ["get","head"],
    url: '/terminal/menus/v1/transfers/{transfer}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowTransferMenuController::__invoke
* @route '/terminal/menus/v1/transfers/{transfer}'
*/
transfer.url = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { transfer: args }
    }

    if (Array.isArray(args)) {
        args = {
            transfer: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        transfer: args.transfer,
    }

    return transfer.definition.url
            .replace('{transfer}', parsedArgs.transfer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowTransferMenuController::__invoke
* @route '/terminal/menus/v1/transfers/{transfer}'
*/
transfer.get = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: transfer.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTransferMenuController::__invoke
* @route '/terminal/menus/v1/transfers/{transfer}'
*/
transfer.head = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: transfer.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Terminals\Http\Controllers\ChooseTransferMenuController::__invoke
* @route '/terminal/menus/v1/transfers/{transfer}'
*/
export const transferChoose = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: transferChoose.url(args, options),
    method: 'post',
})

transferChoose.definition = {
    methods: ["post"],
    url: '/terminal/menus/v1/transfers/{transfer}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\ChooseTransferMenuController::__invoke
* @route '/terminal/menus/v1/transfers/{transfer}'
*/
transferChoose.url = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { transfer: args }
    }

    if (Array.isArray(args)) {
        args = {
            transfer: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        transfer: args.transfer,
    }

    return transferChoose.definition.url
            .replace('{transfer}', parsedArgs.transfer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ChooseTransferMenuController::__invoke
* @route '/terminal/menus/v1/transfers/{transfer}'
*/
transferChoose.post = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: transferChoose.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowProfileMenuController::__invoke
* @route '/terminal/menus/v1/profiles'
*/
export const profiles = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: profiles.url(options),
    method: 'get',
})

profiles.definition = {
    methods: ["get","head"],
    url: '/terminal/menus/v1/profiles',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowProfileMenuController::__invoke
* @route '/terminal/menus/v1/profiles'
*/
profiles.url = (options?: RouteQueryOptions) => {
    return profiles.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowProfileMenuController::__invoke
* @route '/terminal/menus/v1/profiles'
*/
profiles.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: profiles.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowProfileMenuController::__invoke
* @route '/terminal/menus/v1/profiles'
*/
profiles.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: profiles.url(options),
    method: 'head',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowSettingsMenuController::__invoke
* @route '/terminal/menus/v1/settings'
*/
export const settings = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: settings.url(options),
    method: 'get',
})

settings.definition = {
    methods: ["get","head"],
    url: '/terminal/menus/v1/settings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowSettingsMenuController::__invoke
* @route '/terminal/menus/v1/settings'
*/
settings.url = (options?: RouteQueryOptions) => {
    return settings.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowSettingsMenuController::__invoke
* @route '/terminal/menus/v1/settings'
*/
settings.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: settings.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowSettingsMenuController::__invoke
* @route '/terminal/menus/v1/settings'
*/
settings.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: settings.url(options),
    method: 'head',
})

/**
* @see \Domain\Terminals\Http\Controllers\ChooseSettingsMenuController::__invoke
* @route '/terminal/menus/v1/settings'
*/
export const settingsChoose = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: settingsChoose.url(options),
    method: 'post',
})

settingsChoose.definition = {
    methods: ["post"],
    url: '/terminal/menus/v1/settings',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\ChooseSettingsMenuController::__invoke
* @route '/terminal/menus/v1/settings'
*/
settingsChoose.url = (options?: RouteQueryOptions) => {
    return settingsChoose.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ChooseSettingsMenuController::__invoke
* @route '/terminal/menus/v1/settings'
*/
settingsChoose.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: settingsChoose.url(options),
    method: 'post',
})

const menus = {
    choose: Object.assign(choose, choose),
    start: Object.assign(start, start),
    chats: Object.assign(chats, chats),
    connection: Object.assign(connection, connection),
    projectFiles: Object.assign(projectFiles, projectFiles),
    transfer: Object.assign(transfer, transfer),
    transferChoose: Object.assign(transferChoose, transferChoose),
    profiles: Object.assign(profiles, profiles),
    settings: Object.assign(settings, settings),
    settingsChoose: Object.assign(settingsChoose, settingsChoose),
}

export default menus