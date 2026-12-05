import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\GithubHandoverScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/GithubHandoverScriptController.php:17
* @route '/integrations/github/{code}.sh'
*/
const GithubHandoverScriptController = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: GithubHandoverScriptController.url(args, options),
    method: 'get',
})

GithubHandoverScriptController.definition = {
    methods: ["get","head"],
    url: '/integrations/github/{code}.sh',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\GithubHandoverScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/GithubHandoverScriptController.php:17
* @route '/integrations/github/{code}.sh'
*/
GithubHandoverScriptController.url = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return GithubHandoverScriptController.definition.url
            .replace('{code}', parsedArgs.code.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\GithubHandoverScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/GithubHandoverScriptController.php:17
* @route '/integrations/github/{code}.sh'
*/
GithubHandoverScriptController.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: GithubHandoverScriptController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubHandoverScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/GithubHandoverScriptController.php:17
* @route '/integrations/github/{code}.sh'
*/
GithubHandoverScriptController.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: GithubHandoverScriptController.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubHandoverScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/GithubHandoverScriptController.php:17
* @route '/integrations/github/{code}.sh'
*/
const GithubHandoverScriptControllerForm = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: GithubHandoverScriptController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubHandoverScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/GithubHandoverScriptController.php:17
* @route '/integrations/github/{code}.sh'
*/
GithubHandoverScriptControllerForm.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: GithubHandoverScriptController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubHandoverScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/GithubHandoverScriptController.php:17
* @route '/integrations/github/{code}.sh'
*/
GithubHandoverScriptControllerForm.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: GithubHandoverScriptController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

GithubHandoverScriptController.form = GithubHandoverScriptControllerForm

export default GithubHandoverScriptController