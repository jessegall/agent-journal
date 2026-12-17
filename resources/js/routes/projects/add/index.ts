import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
import githubF226c8 from './github'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/folder'
*/
export const folder = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: folder.url(options),
    method: 'get',
})

folder.definition = {
    methods: ["get","head"],
    url: '/projects/add/folder',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/folder'
*/
folder.url = (options?: RouteQueryOptions) => {
    return folder.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/folder'
*/
folder.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: folder.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/folder'
*/
folder.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: folder.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/new'
*/
export const newMethod = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: newMethod.url(options),
    method: 'get',
})

newMethod.definition = {
    methods: ["get","head"],
    url: '/projects/add/new',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/new'
*/
newMethod.url = (options?: RouteQueryOptions) => {
    return newMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/new'
*/
newMethod.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: newMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/new'
*/
newMethod.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: newMethod.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/local'
*/
export const local = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: local.url(options),
    method: 'get',
})

local.definition = {
    methods: ["get","head"],
    url: '/projects/add/local',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/local'
*/
local.url = (options?: RouteQueryOptions) => {
    return local.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/local'
*/
local.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: local.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/local'
*/
local.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: local.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/connected'
*/
export const connected = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: connected.url(options),
    method: 'get',
})

connected.definition = {
    methods: ["get","head"],
    url: '/projects/add/connected',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/connected'
*/
connected.url = (options?: RouteQueryOptions) => {
    return connected.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/connected'
*/
connected.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: connected.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/connected'
*/
connected.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: connected.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github'
*/
export const github = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: github.url(options),
    method: 'get',
})

github.definition = {
    methods: ["get","head"],
    url: '/projects/add/github',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github'
*/
github.url = (options?: RouteQueryOptions) => {
    return github.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github'
*/
github.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: github.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github'
*/
github.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: github.url(options),
    method: 'head',
})

const add = {
    folder: Object.assign(folder, folder),
    new: Object.assign(newMethod, newMethod),
    local: Object.assign(local, local),
    connected: Object.assign(connected, connected),
    github: Object.assign(github, githubF226c8),
}

export default add