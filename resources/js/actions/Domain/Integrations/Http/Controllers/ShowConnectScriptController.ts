import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ShowConnectScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/ShowConnectScriptController.php:24
* @route '/integrations/github/{code}.sh'
*/
const ShowConnectScriptController = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowConnectScriptController.url(args, options),
    method: 'get',
})

ShowConnectScriptController.definition = {
    methods: ["get","head"],
    url: '/integrations/github/{code}.sh',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\ShowConnectScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/ShowConnectScriptController.php:24
* @route '/integrations/github/{code}.sh'
*/
ShowConnectScriptController.url = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ShowConnectScriptController.definition.url
            .replace('{code}', parsedArgs.code.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ShowConnectScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/ShowConnectScriptController.php:24
* @route '/integrations/github/{code}.sh'
*/
ShowConnectScriptController.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowConnectScriptController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\ShowConnectScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/ShowConnectScriptController.php:24
* @route '/integrations/github/{code}.sh'
*/
ShowConnectScriptController.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowConnectScriptController.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Integrations\Http\Controllers\ShowConnectScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/ShowConnectScriptController.php:24
* @route '/integrations/github/{code}.sh'
*/
const ShowConnectScriptControllerForm = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowConnectScriptController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\ShowConnectScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/ShowConnectScriptController.php:24
* @route '/integrations/github/{code}.sh'
*/
ShowConnectScriptControllerForm.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowConnectScriptController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\ShowConnectScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/ShowConnectScriptController.php:24
* @route '/integrations/github/{code}.sh'
*/
ShowConnectScriptControllerForm.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowConnectScriptController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ShowConnectScriptController.form = ShowConnectScriptControllerForm

export default ShowConnectScriptController