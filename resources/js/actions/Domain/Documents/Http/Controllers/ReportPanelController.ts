import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:16
* @route '/reports/{recordKey}/panel'
*/
const ReportPanelController = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ReportPanelController.url(args, options),
    method: 'get',
})

ReportPanelController.definition = {
    methods: ["get","head"],
    url: '/reports/{recordKey}/panel',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:16
* @route '/reports/{recordKey}/panel'
*/
ReportPanelController.url = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { recordKey: args }
    }

    if (Array.isArray(args)) {
        args = {
            recordKey: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        recordKey: args.recordKey,
    }

    return ReportPanelController.definition.url
            .replace('{recordKey}', parsedArgs.recordKey.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:16
* @route '/reports/{recordKey}/panel'
*/
ReportPanelController.get = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ReportPanelController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:16
* @route '/reports/{recordKey}/panel'
*/
ReportPanelController.head = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ReportPanelController.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:16
* @route '/reports/{recordKey}/panel'
*/
const ReportPanelControllerForm = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ReportPanelController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:16
* @route '/reports/{recordKey}/panel'
*/
ReportPanelControllerForm.get = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ReportPanelController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:16
* @route '/reports/{recordKey}/panel'
*/
ReportPanelControllerForm.head = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ReportPanelController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ReportPanelController.form = ReportPanelControllerForm

export default ReportPanelController