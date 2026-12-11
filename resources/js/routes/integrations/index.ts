import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
import imports from './imports'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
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
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations'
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
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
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
* @see Http/Controllers/RenderPageController.php:24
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
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations/{integration}'
*/
show.get = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations/{integration}'
*/
show.head = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations/{integration}'
*/
const showForm = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations/{integration}'
*/
showForm.get = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations/{integration}'
*/
showForm.head = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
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
* @see \Domain\Integrations\Http\Controllers\DeleteIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/DeleteIntegrationAccountController.php:27
* @route '/integrations/{integration}/remove'
*/
export const remove = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: remove.url(args, options),
    method: 'post',
})

remove.definition = {
    methods: ["post"],
    url: '/integrations/{integration}/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\DeleteIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/DeleteIntegrationAccountController.php:27
* @route '/integrations/{integration}/remove'
*/
remove.url = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return remove.definition.url
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\DeleteIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/DeleteIntegrationAccountController.php:27
* @route '/integrations/{integration}/remove'
*/
remove.post = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: remove.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\DeleteIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/DeleteIntegrationAccountController.php:27
* @route '/integrations/{integration}/remove'
*/
const removeForm = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: remove.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\DeleteIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/DeleteIntegrationAccountController.php:27
* @route '/integrations/{integration}/remove'
*/
removeForm.post = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: remove.url(args, options),
    method: 'post',
})

remove.form = removeForm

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
* @see \Domain\Integrations\Http\Controllers\ShowConnectScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/ShowConnectScriptController.php:24
* @route '/integrations/github/{code}.sh'
*/
const scriptForm = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: script.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\ShowConnectScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/ShowConnectScriptController.php:24
* @route '/integrations/github/{code}.sh'
*/
scriptForm.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: script.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\ShowConnectScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/ShowConnectScriptController.php:24
* @route '/integrations/github/{code}.sh'
*/
scriptForm.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: script.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

script.form = scriptForm

/**
* @see \Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/UpdateIntegrationAccountController.php:27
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
* @see domain/Integrations/src/Http/Controllers/UpdateIntegrationAccountController.php:27
* @route '/integrations/github/connect'
*/
connect.url = (options?: RouteQueryOptions) => {
    return connect.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/UpdateIntegrationAccountController.php:27
* @route '/integrations/github/connect'
*/
connect.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: connect.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/UpdateIntegrationAccountController.php:27
* @route '/integrations/github/connect'
*/
const connectForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: connect.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/UpdateIntegrationAccountController.php:27
* @route '/integrations/github/connect'
*/
connectForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: connect.url(options),
    method: 'post',
})

connect.form = connectForm

const integrations = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
    imports: Object.assign(imports, imports),
    remove: Object.assign(remove, remove),
    script: Object.assign(script, script),
    connect: Object.assign(connect, connect),
}

export default integrations