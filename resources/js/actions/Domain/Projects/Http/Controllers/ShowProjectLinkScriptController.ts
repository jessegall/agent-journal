import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\ShowProjectLinkScriptController::__invoke
* @see domain/Projects/src/Http/Controllers/ShowProjectLinkScriptController.php:25
* @route '/projects/link/{code}.sh'
*/
const ShowProjectLinkScriptController = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowProjectLinkScriptController.url(args, options),
    method: 'get',
})

ShowProjectLinkScriptController.definition = {
    methods: ["get","head"],
    url: '/projects/link/{code}.sh',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectLinkScriptController::__invoke
* @see domain/Projects/src/Http/Controllers/ShowProjectLinkScriptController.php:25
* @route '/projects/link/{code}.sh'
*/
ShowProjectLinkScriptController.url = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ShowProjectLinkScriptController.definition.url
            .replace('{code}', parsedArgs.code.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectLinkScriptController::__invoke
* @see domain/Projects/src/Http/Controllers/ShowProjectLinkScriptController.php:25
* @route '/projects/link/{code}.sh'
*/
ShowProjectLinkScriptController.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowProjectLinkScriptController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectLinkScriptController::__invoke
* @see domain/Projects/src/Http/Controllers/ShowProjectLinkScriptController.php:25
* @route '/projects/link/{code}.sh'
*/
ShowProjectLinkScriptController.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowProjectLinkScriptController.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectLinkScriptController::__invoke
* @see domain/Projects/src/Http/Controllers/ShowProjectLinkScriptController.php:25
* @route '/projects/link/{code}.sh'
*/
const ShowProjectLinkScriptControllerForm = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowProjectLinkScriptController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectLinkScriptController::__invoke
* @see domain/Projects/src/Http/Controllers/ShowProjectLinkScriptController.php:25
* @route '/projects/link/{code}.sh'
*/
ShowProjectLinkScriptControllerForm.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowProjectLinkScriptController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectLinkScriptController::__invoke
* @see domain/Projects/src/Http/Controllers/ShowProjectLinkScriptController.php:25
* @route '/projects/link/{code}.sh'
*/
ShowProjectLinkScriptControllerForm.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowProjectLinkScriptController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ShowProjectLinkScriptController.form = ShowProjectLinkScriptControllerForm

export default ShowProjectLinkScriptController