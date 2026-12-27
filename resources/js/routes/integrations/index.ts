import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
import imports from './imports'
import publications from './publications'
import git from './git'
import github from './github'
import icons from './icons'
import approve from './approve'
import gitServers from './git-servers'
import token from './token'
import services from './services'
import sentry from './sentry'
import proposals from './proposals'
import versions from './versions'
import remoteSignIn from './remote-sign-in'
import changes from './changes'
/**
* @see \Domain\Integrations\Http\Controllers\ShowConnectScriptController::__invoke
* @route '/github/{code}'
*/
export const script = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: script.url(args, options),
    method: 'get',
})

script.definition = {
    methods: ["get","head"],
    url: '/github/{code}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\ShowConnectScriptController::__invoke
* @route '/github/{code}'
*/
script.url = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { code: args }
    }

    if (Array.isArray(args)) {
        args = {
            code: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        code: args.code,
    }

    return script.definition.url
            .replace('{code}', parsedArgs.code.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ShowConnectScriptController::__invoke
* @route '/github/{code}'
*/
script.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: script.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\ShowConnectScriptController::__invoke
* @route '/github/{code}'
*/
script.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: script.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController::__invoke
* @route '/integrations/github/connect'
*/
export const connect = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: connect.url(options),
    method: 'post',
})

connect.definition = {
    methods: ["post"],
    url: '/integrations/github/connect',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController::__invoke
* @route '/integrations/github/connect'
*/
connect.url = (options?: RouteQueryOptions) => {
    return connect.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController::__invoke
* @route '/integrations/github/connect'
*/
connect.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: connect.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\StartSignInAgainController::__invoke
* @route '/integrations/{integration}/sign-in-again'
*/
export const signInAgain = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: signInAgain.url(args, options),
    method: 'post',
})

signInAgain.definition = {
    methods: ["post"],
    url: '/integrations/{integration}/sign-in-again',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\StartSignInAgainController::__invoke
* @route '/integrations/{integration}/sign-in-again'
*/
signInAgain.url = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { integration: args }
    }

    if (Array.isArray(args)) {
        args = {
            integration: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        integration: args.integration,
    }

    return signInAgain.definition.url
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\StartSignInAgainController::__invoke
* @route '/integrations/{integration}/sign-in-again'
*/
signInAgain.post = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: signInAgain.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/integrations',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/{integration}/lists/{tool}'
*/
export const list = (args: { integration: string | number, tool: string | number } | [integration: string | number, tool: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: list.url(args, options),
    method: 'get',
})

list.definition = {
    methods: ["get","head"],
    url: '/integrations/{integration}/lists/{tool}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/{integration}/lists/{tool}'
*/
list.url = (args: { integration: string | number, tool: string | number } | [integration: string | number, tool: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            integration: args[0],
            tool: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        integration: args.integration,
        tool: args.tool,
    }

    return list.definition.url
            .replace('{integration}', parsedArgs.integration.toString())
            .replace('{tool}', parsedArgs.tool.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/{integration}/lists/{tool}'
*/
list.get = (args: { integration: string | number, tool: string | number } | [integration: string | number, tool: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: list.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/{integration}/lists/{tool}'
*/
list.head = (args: { integration: string | number, tool: string | number } | [integration: string | number, tool: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: list.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/{integration}'
*/
export const show = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/integrations/{integration}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/{integration}'
*/
show.url = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { integration: args }
    }

    if (Array.isArray(args)) {
        args = {
            integration: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        integration: args.integration,
    }

    return show.definition.url
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/{integration}'
*/
show.get = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/{integration}'
*/
show.head = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/{integration}/calls'
*/
export const calls = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: calls.url(args, options),
    method: 'get',
})

calls.definition = {
    methods: ["get","head"],
    url: '/integrations/{integration}/calls',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/{integration}/calls'
*/
calls.url = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { integration: args }
    }

    if (Array.isArray(args)) {
        args = {
            integration: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        integration: args.integration,
    }

    return calls.definition.url
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/{integration}/calls'
*/
calls.get = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: calls.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/integrations/{integration}/calls'
*/
calls.head = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: calls.url(args, options),
    method: 'head',
})

const integrations = {
    script: Object.assign(script, script),
    imports: Object.assign(imports, imports),
    publications: Object.assign(publications, publications),
    git: Object.assign(git, git),
    github: Object.assign(github, github),
    connect: Object.assign(connect, connect),
    icons: Object.assign(icons, icons),
    approve: Object.assign(approve, approve),
    gitServers: Object.assign(gitServers, gitServers),
    token: Object.assign(token, token),
    services: Object.assign(services, services),
    sentry: Object.assign(sentry, sentry),
    proposals: Object.assign(proposals, proposals),
    signInAgain: Object.assign(signInAgain, signInAgain),
    versions: Object.assign(versions, versions),
    remoteSignIn: Object.assign(remoteSignIn, remoteSignIn),
    index: Object.assign(index, index),
    list: Object.assign(list, list),
    show: Object.assign(show, show),
    calls: Object.assign(calls, calls),
    changes: Object.assign(changes, changes),
}

export default integrations