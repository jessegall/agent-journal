import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Documents\Http\Controllers\DocumentPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/DocumentPanelController.php:15
* @route '/documents/{recordKey}/panel'
*/
const DocumentPanelController = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: DocumentPanelController.url(args, options),
    method: 'get',
})

DocumentPanelController.definition = {
    methods: ["get","head"],
    url: '/documents/{recordKey}/panel',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\DocumentPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/DocumentPanelController.php:15
* @route '/documents/{recordKey}/panel'
*/
DocumentPanelController.url = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return DocumentPanelController.definition.url
            .replace('{recordKey}', parsedArgs.recordKey.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/DocumentPanelController.php:15
* @route '/documents/{recordKey}/panel'
*/
DocumentPanelController.get = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: DocumentPanelController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/DocumentPanelController.php:15
* @route '/documents/{recordKey}/panel'
*/
DocumentPanelController.head = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: DocumentPanelController.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/DocumentPanelController.php:15
* @route '/documents/{recordKey}/panel'
*/
const DocumentPanelControllerForm = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: DocumentPanelController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/DocumentPanelController.php:15
* @route '/documents/{recordKey}/panel'
*/
DocumentPanelControllerForm.get = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: DocumentPanelController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/DocumentPanelController.php:15
* @route '/documents/{recordKey}/panel'
*/
DocumentPanelControllerForm.head = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: DocumentPanelController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

DocumentPanelController.form = DocumentPanelControllerForm

export default DocumentPanelController