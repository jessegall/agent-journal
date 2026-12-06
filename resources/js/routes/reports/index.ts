import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:15
* @route '/reports/{recordKey}/panel'
*/
export const panel = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: panel.url(args, options),
    method: 'get',
})

panel.definition = {
    methods: ["get","head"],
    url: '/reports/{recordKey}/panel',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:15
* @route '/reports/{recordKey}/panel'
*/
panel.url = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return panel.definition.url
            .replace('{recordKey}', parsedArgs.recordKey.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:15
* @route '/reports/{recordKey}/panel'
*/
panel.get = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: panel.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:15
* @route '/reports/{recordKey}/panel'
*/
panel.head = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: panel.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:15
* @route '/reports/{recordKey}/panel'
*/
const panelForm = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: panel.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:15
* @route '/reports/{recordKey}/panel'
*/
panelForm.get = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: panel.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:15
* @route '/reports/{recordKey}/panel'
*/
panelForm.head = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: panel.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

panel.form = panelForm

const reports = {
    panel: Object.assign(panel, panel),
}

export default reports