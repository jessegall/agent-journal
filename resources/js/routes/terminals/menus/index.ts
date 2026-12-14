import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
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
    settings: Object.assign(settings, settings),
    settingsChoose: Object.assign(settingsChoose, settingsChoose),
}

export default menus