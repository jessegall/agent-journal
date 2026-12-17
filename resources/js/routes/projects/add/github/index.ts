import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/token'
*/
export const token = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: token.url(options),
    method: 'get',
})

token.definition = {
    methods: ["get","head"],
    url: '/projects/add/github/token',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/token'
*/
token.url = (options?: RouteQueryOptions) => {
    return token.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/token'
*/
token.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: token.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/token'
*/
token.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: token.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/command'
*/
export const command = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: command.url(options),
    method: 'get',
})

command.definition = {
    methods: ["get","head"],
    url: '/projects/add/github/command',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/command'
*/
command.url = (options?: RouteQueryOptions) => {
    return command.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/command'
*/
command.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: command.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/command'
*/
command.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: command.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/accounts'
*/
export const accounts = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: accounts.url(options),
    method: 'get',
})

accounts.definition = {
    methods: ["get","head"],
    url: '/projects/add/github/accounts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/accounts'
*/
accounts.url = (options?: RouteQueryOptions) => {
    return accounts.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/accounts'
*/
accounts.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: accounts.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/accounts'
*/
accounts.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: accounts.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/repositories'
*/
export const repositories = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: repositories.url(options),
    method: 'get',
})

repositories.definition = {
    methods: ["get","head"],
    url: '/projects/add/github/repositories',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/repositories'
*/
repositories.url = (options?: RouteQueryOptions) => {
    return repositories.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/repositories'
*/
repositories.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: repositories.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/repositories'
*/
repositories.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: repositories.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/preview'
*/
export const preview = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: preview.url(options),
    method: 'get',
})

preview.definition = {
    methods: ["get","head"],
    url: '/projects/add/github/preview',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/preview'
*/
preview.url = (options?: RouteQueryOptions) => {
    return preview.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/preview'
*/
preview.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: preview.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/preview'
*/
preview.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: preview.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/connecting'
*/
export const connecting = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: connecting.url(options),
    method: 'get',
})

connecting.definition = {
    methods: ["get","head"],
    url: '/projects/add/github/connecting',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/connecting'
*/
connecting.url = (options?: RouteQueryOptions) => {
    return connecting.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/connecting'
*/
connecting.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: connecting.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/add/github/connecting'
*/
connecting.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: connecting.url(options),
    method: 'head',
})

const github = {
    token: Object.assign(token, token),
    command: Object.assign(command, command),
    accounts: Object.assign(accounts, accounts),
    repositories: Object.assign(repositories, repositories),
    preview: Object.assign(preview, preview),
    connecting: Object.assign(connecting, connecting),
}

export default github