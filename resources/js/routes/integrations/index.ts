import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see app/Http/Controllers/RenderPageController.php:24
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
* @see app/Http/Controllers/RenderPageController.php:24
* @route '/integrations'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see app/Http/Controllers/RenderPageController.php:24
* @route '/integrations'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see app/Http/Controllers/RenderPageController.php:24
* @route '/integrations'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see app/Http/Controllers/RenderPageController.php:24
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
* @see app/Http/Controllers/RenderPageController.php:24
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
* @see app/Http/Controllers/RenderPageController.php:24
* @route '/integrations/{integration}'
*/
show.get = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see app/Http/Controllers/RenderPageController.php:24
* @route '/integrations/{integration}'
*/
show.head = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Integrations\Http\Controllers\ShowConnectScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/ShowConnectScriptController.php:24
* @route '/integrations/github/{code}.sh'
*/
export const script = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: script.url(args, options),
    method: 'get',
})

script.definition = {
    methods: ["get","head"],
    url: '/integrations/github/{code}.sh',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\ShowConnectScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/ShowConnectScriptController.php:24
* @route '/integrations/github/{code}.sh'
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
* @see domain/Integrations/src/Http/Controllers/ShowConnectScriptController.php:24
* @route '/integrations/github/{code}.sh'
*/
script.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: script.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\ShowConnectScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/ShowConnectScriptController.php:24
* @route '/integrations/github/{code}.sh'
*/
script.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: script.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/UpdateIntegrationAccountController.php:26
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
* @see domain/Integrations/src/Http/Controllers/UpdateIntegrationAccountController.php:26
* @route '/integrations/github/connect'
*/
connect.url = (options?: RouteQueryOptions) => {
    return connect.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/UpdateIntegrationAccountController.php:26
* @route '/integrations/github/connect'
*/
connect.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: connect.url(options),
    method: 'post',
})

const integrations = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
    script: Object.assign(script, script),
    connect: Object.assign(connect, connect),
}

export default integrations