import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\FolderReportScriptController::__invoke
* @see app/Http/Controllers/Connections/FolderReportScriptController.php:19
* @route '/{code}.sh'
*/
const FolderReportScriptController = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: FolderReportScriptController.url(args, options),
    method: 'get',
})

FolderReportScriptController.definition = {
    methods: ["get","head"],
    url: '/{code}.sh',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Connections\FolderReportScriptController::__invoke
* @see app/Http/Controllers/Connections/FolderReportScriptController.php:19
* @route '/{code}.sh'
*/
FolderReportScriptController.url = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return FolderReportScriptController.definition.url
            .replace('{code}', parsedArgs.code.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\FolderReportScriptController::__invoke
* @see app/Http/Controllers/Connections/FolderReportScriptController.php:19
* @route '/{code}.sh'
*/
FolderReportScriptController.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: FolderReportScriptController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\FolderReportScriptController::__invoke
* @see app/Http/Controllers/Connections/FolderReportScriptController.php:19
* @route '/{code}.sh'
*/
FolderReportScriptController.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: FolderReportScriptController.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Connections\FolderReportScriptController::__invoke
* @see app/Http/Controllers/Connections/FolderReportScriptController.php:19
* @route '/{code}.sh'
*/
const FolderReportScriptControllerForm = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: FolderReportScriptController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\FolderReportScriptController::__invoke
* @see app/Http/Controllers/Connections/FolderReportScriptController.php:19
* @route '/{code}.sh'
*/
FolderReportScriptControllerForm.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: FolderReportScriptController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\FolderReportScriptController::__invoke
* @see app/Http/Controllers/Connections/FolderReportScriptController.php:19
* @route '/{code}.sh'
*/
FolderReportScriptControllerForm.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: FolderReportScriptController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

FolderReportScriptController.form = FolderReportScriptControllerForm

export default FolderReportScriptController