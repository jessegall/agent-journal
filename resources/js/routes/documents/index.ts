import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Documents\Http\Controllers\DocumentPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/DocumentPanelController.php:16
* @route '/documents/{recordKey}/panel'
*/
export const panel = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: panel.url(args, options),
    method: 'get',
})

panel.definition = {
    methods: ["get","head"],
    url: '/documents/{recordKey}/panel',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\DocumentPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/DocumentPanelController.php:16
* @route '/documents/{recordKey}/panel'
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
* @see \Domain\Documents\Http\Controllers\DocumentPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/DocumentPanelController.php:16
* @route '/documents/{recordKey}/panel'
*/
panel.get = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: panel.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/DocumentPanelController.php:16
* @route '/documents/{recordKey}/panel'
*/
panel.head = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: panel.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/DocumentPanelController.php:16
* @route '/documents/{recordKey}/panel'
*/
const panelForm = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: panel.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/DocumentPanelController.php:16
* @route '/documents/{recordKey}/panel'
*/
panelForm.get = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: panel.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/DocumentPanelController.php:16
* @route '/documents/{recordKey}/panel'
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

/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:16
* @route '/reports/{recordKey}/panel'
*/
export const reportPanel = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: reportPanel.url(args, options),
    method: 'get',
})

reportPanel.definition = {
    methods: ["get","head"],
    url: '/reports/{recordKey}/panel',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:16
* @route '/reports/{recordKey}/panel'
*/
reportPanel.url = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return reportPanel.definition.url
            .replace('{recordKey}', parsedArgs.recordKey.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:16
* @route '/reports/{recordKey}/panel'
*/
reportPanel.get = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: reportPanel.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:16
* @route '/reports/{recordKey}/panel'
*/
reportPanel.head = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: reportPanel.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:16
* @route '/reports/{recordKey}/panel'
*/
const reportPanelForm = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reportPanel.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:16
* @route '/reports/{recordKey}/panel'
*/
reportPanelForm.get = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reportPanel.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\ReportPanelController::__invoke
* @see domain/Documents/src/Http/Controllers/ReportPanelController.php:16
* @route '/reports/{recordKey}/panel'
*/
reportPanelForm.head = (args: { recordKey: string | number } | [recordKey: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reportPanel.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

reportPanel.form = reportPanelForm

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::library
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:24
* @route '/documents'
*/
export const library = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: library.url(options),
    method: 'get',
})

library.definition = {
    methods: ["get","head"],
    url: '/documents',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::library
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:24
* @route '/documents'
*/
library.url = (options?: RouteQueryOptions) => {
    return library.definition.url + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::library
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:24
* @route '/documents'
*/
library.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: library.url(options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::library
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:24
* @route '/documents'
*/
library.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: library.url(options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::library
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:24
* @route '/documents'
*/
const libraryForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: library.url(options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::library
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:24
* @route '/documents'
*/
libraryForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: library.url(options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::library
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:24
* @route '/documents'
*/
libraryForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: library.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

library.form = libraryForm

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:29
* @route '/documents/docs/{document}'
*/
export const document = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: document.url(args, options),
    method: 'get',
})

document.definition = {
    methods: ["get","head"],
    url: '/documents/docs/{document}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:29
* @route '/documents/docs/{document}'
*/
document.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { document: args }
    }

    if (Array.isArray(args)) {
        args = {
            document: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        document: args.document,
    }

    return document.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:29
* @route '/documents/docs/{document}'
*/
document.get = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: document.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:29
* @route '/documents/docs/{document}'
*/
document.head = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: document.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:29
* @route '/documents/docs/{document}'
*/
const documentForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: document.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:29
* @route '/documents/docs/{document}'
*/
documentForm.get = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: document.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:29
* @route '/documents/docs/{document}'
*/
documentForm.head = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: document.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

document.form = documentForm

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentHistory
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:34
* @route '/documents/docs/{document}/history'
*/
export const documentHistory = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: documentHistory.url(args, options),
    method: 'get',
})

documentHistory.definition = {
    methods: ["get","head"],
    url: '/documents/docs/{document}/history',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentHistory
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:34
* @route '/documents/docs/{document}/history'
*/
documentHistory.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { document: args }
    }

    if (Array.isArray(args)) {
        args = {
            document: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        document: args.document,
    }

    return documentHistory.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentHistory
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:34
* @route '/documents/docs/{document}/history'
*/
documentHistory.get = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: documentHistory.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentHistory
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:34
* @route '/documents/docs/{document}/history'
*/
documentHistory.head = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: documentHistory.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentHistory
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:34
* @route '/documents/docs/{document}/history'
*/
const documentHistoryForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: documentHistory.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentHistory
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:34
* @route '/documents/docs/{document}/history'
*/
documentHistoryForm.get = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: documentHistory.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentHistory
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:34
* @route '/documents/docs/{document}/history'
*/
documentHistoryForm.head = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: documentHistory.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

documentHistory.form = documentHistoryForm

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentLinks
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:39
* @route '/documents/docs/{document}/links'
*/
export const documentLinks = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: documentLinks.url(args, options),
    method: 'get',
})

documentLinks.definition = {
    methods: ["get","head"],
    url: '/documents/docs/{document}/links',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentLinks
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:39
* @route '/documents/docs/{document}/links'
*/
documentLinks.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { document: args }
    }

    if (Array.isArray(args)) {
        args = {
            document: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        document: args.document,
    }

    return documentLinks.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentLinks
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:39
* @route '/documents/docs/{document}/links'
*/
documentLinks.get = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: documentLinks.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentLinks
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:39
* @route '/documents/docs/{document}/links'
*/
documentLinks.head = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: documentLinks.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentLinks
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:39
* @route '/documents/docs/{document}/links'
*/
const documentLinksForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: documentLinks.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentLinks
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:39
* @route '/documents/docs/{document}/links'
*/
documentLinksForm.get = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: documentLinks.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentLinks
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:39
* @route '/documents/docs/{document}/links'
*/
documentLinksForm.head = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: documentLinks.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

documentLinks.form = documentLinksForm

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentDetails
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:44
* @route '/documents/docs/{document}/details'
*/
export const documentDetails = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: documentDetails.url(args, options),
    method: 'get',
})

documentDetails.definition = {
    methods: ["get","head"],
    url: '/documents/docs/{document}/details',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentDetails
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:44
* @route '/documents/docs/{document}/details'
*/
documentDetails.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { document: args }
    }

    if (Array.isArray(args)) {
        args = {
            document: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        document: args.document,
    }

    return documentDetails.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentDetails
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:44
* @route '/documents/docs/{document}/details'
*/
documentDetails.get = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: documentDetails.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentDetails
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:44
* @route '/documents/docs/{document}/details'
*/
documentDetails.head = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: documentDetails.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentDetails
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:44
* @route '/documents/docs/{document}/details'
*/
const documentDetailsForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: documentDetails.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentDetails
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:44
* @route '/documents/docs/{document}/details'
*/
documentDetailsForm.get = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: documentDetails.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentDetails
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:44
* @route '/documents/docs/{document}/details'
*/
documentDetailsForm.head = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: documentDetails.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

documentDetails.form = documentDetailsForm

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportLinks
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:54
* @route '/documents/reports/{report}/links'
*/
export const reportLinks = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: reportLinks.url(args, options),
    method: 'get',
})

reportLinks.definition = {
    methods: ["get","head"],
    url: '/documents/reports/{report}/links',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportLinks
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:54
* @route '/documents/reports/{report}/links'
*/
reportLinks.url = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { report: args }
    }

    if (Array.isArray(args)) {
        args = {
            report: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        report: args.report,
    }

    return reportLinks.definition.url
            .replace('{report}', parsedArgs.report.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportLinks
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:54
* @route '/documents/reports/{report}/links'
*/
reportLinks.get = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: reportLinks.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportLinks
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:54
* @route '/documents/reports/{report}/links'
*/
reportLinks.head = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: reportLinks.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportLinks
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:54
* @route '/documents/reports/{report}/links'
*/
const reportLinksForm = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reportLinks.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportLinks
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:54
* @route '/documents/reports/{report}/links'
*/
reportLinksForm.get = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reportLinks.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportLinks
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:54
* @route '/documents/reports/{report}/links'
*/
reportLinksForm.head = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reportLinks.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

reportLinks.form = reportLinksForm

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportDetails
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:59
* @route '/documents/reports/{report}/details'
*/
export const reportDetails = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: reportDetails.url(args, options),
    method: 'get',
})

reportDetails.definition = {
    methods: ["get","head"],
    url: '/documents/reports/{report}/details',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportDetails
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:59
* @route '/documents/reports/{report}/details'
*/
reportDetails.url = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { report: args }
    }

    if (Array.isArray(args)) {
        args = {
            report: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        report: args.report,
    }

    return reportDetails.definition.url
            .replace('{report}', parsedArgs.report.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportDetails
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:59
* @route '/documents/reports/{report}/details'
*/
reportDetails.get = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: reportDetails.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportDetails
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:59
* @route '/documents/reports/{report}/details'
*/
reportDetails.head = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: reportDetails.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportDetails
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:59
* @route '/documents/reports/{report}/details'
*/
const reportDetailsForm = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reportDetails.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportDetails
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:59
* @route '/documents/reports/{report}/details'
*/
reportDetailsForm.get = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reportDetails.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportDetails
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:59
* @route '/documents/reports/{report}/details'
*/
reportDetailsForm.head = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reportDetails.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

reportDetails.form = reportDetailsForm

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::revision
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:64
* @route '/documents/docs/{document}/revisions/{revision}'
*/
export const revision = (args: { document: string | number, revision: string | number } | [document: string | number, revision: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: revision.url(args, options),
    method: 'get',
})

revision.definition = {
    methods: ["get","head"],
    url: '/documents/docs/{document}/revisions/{revision}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::revision
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:64
* @route '/documents/docs/{document}/revisions/{revision}'
*/
revision.url = (args: { document: string | number, revision: string | number } | [document: string | number, revision: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            document: args[0],
            revision: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        document: args.document,
        revision: args.revision,
    }

    return revision.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace('{revision}', parsedArgs.revision.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::revision
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:64
* @route '/documents/docs/{document}/revisions/{revision}'
*/
revision.get = (args: { document: string | number, revision: string | number } | [document: string | number, revision: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: revision.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::revision
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:64
* @route '/documents/docs/{document}/revisions/{revision}'
*/
revision.head = (args: { document: string | number, revision: string | number } | [document: string | number, revision: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: revision.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::revision
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:64
* @route '/documents/docs/{document}/revisions/{revision}'
*/
const revisionForm = (args: { document: string | number, revision: string | number } | [document: string | number, revision: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: revision.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::revision
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:64
* @route '/documents/docs/{document}/revisions/{revision}'
*/
revisionForm.get = (args: { document: string | number, revision: string | number } | [document: string | number, revision: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: revision.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::revision
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:64
* @route '/documents/docs/{document}/revisions/{revision}'
*/
revisionForm.head = (args: { document: string | number, revision: string | number } | [document: string | number, revision: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: revision.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

revision.form = revisionForm

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:49
* @route '/documents/reports/{report}'
*/
export const report = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: report.url(args, options),
    method: 'get',
})

report.definition = {
    methods: ["get","head"],
    url: '/documents/reports/{report}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:49
* @route '/documents/reports/{report}'
*/
report.url = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { report: args }
    }

    if (Array.isArray(args)) {
        args = {
            report: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        report: args.report,
    }

    return report.definition.url
            .replace('{report}', parsedArgs.report.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:49
* @route '/documents/reports/{report}'
*/
report.get = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: report.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:49
* @route '/documents/reports/{report}'
*/
report.head = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: report.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:49
* @route '/documents/reports/{report}'
*/
const reportForm = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: report.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:49
* @route '/documents/reports/{report}'
*/
reportForm.get = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: report.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:49
* @route '/documents/reports/{report}'
*/
reportForm.head = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: report.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

report.form = reportForm

/**
* @see \Domain\Documents\Http\Controllers\CreateDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateDocumentPageController.php:19
* @route '/documents/docs'
*/
export const createDocument = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: createDocument.url(options),
    method: 'post',
})

createDocument.definition = {
    methods: ["post"],
    url: '/documents/docs',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\CreateDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateDocumentPageController.php:19
* @route '/documents/docs'
*/
createDocument.url = (options?: RouteQueryOptions) => {
    return createDocument.definition.url + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\CreateDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateDocumentPageController.php:19
* @route '/documents/docs'
*/
createDocument.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: createDocument.url(options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\CreateDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateDocumentPageController.php:19
* @route '/documents/docs'
*/
const createDocumentForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: createDocument.url(options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\CreateDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateDocumentPageController.php:19
* @route '/documents/docs'
*/
createDocumentForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: createDocument.url(options),
    method: 'post',
})

createDocument.form = createDocumentForm

/**
* @see \Domain\Documents\Http\Controllers\CreateReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateReportPageController.php:19
* @route '/documents/reports'
*/
export const createReport = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: createReport.url(options),
    method: 'post',
})

createReport.definition = {
    methods: ["post"],
    url: '/documents/reports',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\CreateReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateReportPageController.php:19
* @route '/documents/reports'
*/
createReport.url = (options?: RouteQueryOptions) => {
    return createReport.definition.url + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\CreateReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateReportPageController.php:19
* @route '/documents/reports'
*/
createReport.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: createReport.url(options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\CreateReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateReportPageController.php:19
* @route '/documents/reports'
*/
const createReportForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: createReport.url(options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\CreateReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateReportPageController.php:19
* @route '/documents/reports'
*/
createReportForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: createReport.url(options),
    method: 'post',
})

createReport.form = createReportForm

/**
* @see \Domain\Documents\Http\Controllers\OpenDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/OpenDocumentPageController.php:17
* @route '/documents/docs/{document}/open'
*/
export const openDocument = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: openDocument.url(args, options),
    method: 'post',
})

openDocument.definition = {
    methods: ["post"],
    url: '/documents/docs/{document}/open',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\OpenDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/OpenDocumentPageController.php:17
* @route '/documents/docs/{document}/open'
*/
openDocument.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { document: args }
    }

    if (Array.isArray(args)) {
        args = {
            document: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        document: args.document,
    }

    return openDocument.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\OpenDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/OpenDocumentPageController.php:17
* @route '/documents/docs/{document}/open'
*/
openDocument.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: openDocument.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\OpenDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/OpenDocumentPageController.php:17
* @route '/documents/docs/{document}/open'
*/
const openDocumentForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: openDocument.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\OpenDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/OpenDocumentPageController.php:17
* @route '/documents/docs/{document}/open'
*/
openDocumentForm.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: openDocument.url(args, options),
    method: 'post',
})

openDocument.form = openDocumentForm

/**
* @see \Domain\Documents\Http\Controllers\SaveDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SaveDraftPageController.php:20
* @route '/documents/docs/{document}/save'
*/
export const saveDraft = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveDraft.url(args, options),
    method: 'post',
})

saveDraft.definition = {
    methods: ["post"],
    url: '/documents/docs/{document}/save',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\SaveDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SaveDraftPageController.php:20
* @route '/documents/docs/{document}/save'
*/
saveDraft.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { document: args }
    }

    if (Array.isArray(args)) {
        args = {
            document: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        document: args.document,
    }

    return saveDraft.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\SaveDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SaveDraftPageController.php:20
* @route '/documents/docs/{document}/save'
*/
saveDraft.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveDraft.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\SaveDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SaveDraftPageController.php:20
* @route '/documents/docs/{document}/save'
*/
const saveDraftForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveDraft.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\SaveDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SaveDraftPageController.php:20
* @route '/documents/docs/{document}/save'
*/
saveDraftForm.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveDraft.url(args, options),
    method: 'post',
})

saveDraft.form = saveDraftForm

/**
* @see \Domain\Documents\Http\Controllers\CloseDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CloseDraftPageController.php:17
* @route '/documents/docs/{document}/close'
*/
export const closeDraft = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: closeDraft.url(args, options),
    method: 'post',
})

closeDraft.definition = {
    methods: ["post"],
    url: '/documents/docs/{document}/close',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\CloseDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CloseDraftPageController.php:17
* @route '/documents/docs/{document}/close'
*/
closeDraft.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { document: args }
    }

    if (Array.isArray(args)) {
        args = {
            document: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        document: args.document,
    }

    return closeDraft.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\CloseDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CloseDraftPageController.php:17
* @route '/documents/docs/{document}/close'
*/
closeDraft.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: closeDraft.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\CloseDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CloseDraftPageController.php:17
* @route '/documents/docs/{document}/close'
*/
const closeDraftForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: closeDraft.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\CloseDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CloseDraftPageController.php:17
* @route '/documents/docs/{document}/close'
*/
closeDraftForm.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: closeDraft.url(args, options),
    method: 'post',
})

closeDraft.form = closeDraftForm

/**
* @see \Domain\Documents\Http\Controllers\SettleDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleDocumentPageController.php:17
* @route '/documents/docs/{document}/settle'
*/
export const settleDocument = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: settleDocument.url(args, options),
    method: 'post',
})

settleDocument.definition = {
    methods: ["post"],
    url: '/documents/docs/{document}/settle',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\SettleDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleDocumentPageController.php:17
* @route '/documents/docs/{document}/settle'
*/
settleDocument.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { document: args }
    }

    if (Array.isArray(args)) {
        args = {
            document: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        document: args.document,
    }

    return settleDocument.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\SettleDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleDocumentPageController.php:17
* @route '/documents/docs/{document}/settle'
*/
settleDocument.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: settleDocument.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\SettleDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleDocumentPageController.php:17
* @route '/documents/docs/{document}/settle'
*/
const settleDocumentForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: settleDocument.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\SettleDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleDocumentPageController.php:17
* @route '/documents/docs/{document}/settle'
*/
settleDocumentForm.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: settleDocument.url(args, options),
    method: 'post',
})

settleDocument.form = settleDocumentForm

/**
* @see \Domain\Documents\Http\Controllers\RecoverDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RecoverDocumentPageController.php:17
* @route '/documents/docs/{document}/recover'
*/
export const recoverDraft = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: recoverDraft.url(args, options),
    method: 'post',
})

recoverDraft.definition = {
    methods: ["post"],
    url: '/documents/docs/{document}/recover',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\RecoverDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RecoverDocumentPageController.php:17
* @route '/documents/docs/{document}/recover'
*/
recoverDraft.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { document: args }
    }

    if (Array.isArray(args)) {
        args = {
            document: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        document: args.document,
    }

    return recoverDraft.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\RecoverDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RecoverDocumentPageController.php:17
* @route '/documents/docs/{document}/recover'
*/
recoverDraft.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: recoverDraft.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\RecoverDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RecoverDocumentPageController.php:17
* @route '/documents/docs/{document}/recover'
*/
const recoverDraftForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: recoverDraft.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\RecoverDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RecoverDocumentPageController.php:17
* @route '/documents/docs/{document}/recover'
*/
recoverDraftForm.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: recoverDraft.url(args, options),
    method: 'post',
})

recoverDraft.form = recoverDraftForm

/**
* @see \Domain\Documents\Http\Controllers\RequestDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RequestDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
export const requestFeedback = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestFeedback.url(args, options),
    method: 'post',
})

requestFeedback.definition = {
    methods: ["post"],
    url: '/documents/docs/{document}/feedback',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\RequestDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RequestDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
requestFeedback.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { document: args }
    }

    if (Array.isArray(args)) {
        args = {
            document: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        document: args.document,
    }

    return requestFeedback.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\RequestDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RequestDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
requestFeedback.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestFeedback.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\RequestDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RequestDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
const requestFeedbackForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestFeedback.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\RequestDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RequestDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
requestFeedbackForm.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestFeedback.url(args, options),
    method: 'post',
})

requestFeedback.form = requestFeedbackForm

/**
* @see \Domain\Documents\Http\Controllers\SettleReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleReportPageController.php:17
* @route '/documents/reports/{report}/settle'
*/
export const settleReport = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: settleReport.url(args, options),
    method: 'post',
})

settleReport.definition = {
    methods: ["post"],
    url: '/documents/reports/{report}/settle',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\SettleReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleReportPageController.php:17
* @route '/documents/reports/{report}/settle'
*/
settleReport.url = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { report: args }
    }

    if (Array.isArray(args)) {
        args = {
            report: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        report: args.report,
    }

    return settleReport.definition.url
            .replace('{report}', parsedArgs.report.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\SettleReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleReportPageController.php:17
* @route '/documents/reports/{report}/settle'
*/
settleReport.post = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: settleReport.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\SettleReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleReportPageController.php:17
* @route '/documents/reports/{report}/settle'
*/
const settleReportForm = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: settleReport.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\SettleReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleReportPageController.php:17
* @route '/documents/reports/{report}/settle'
*/
settleReportForm.post = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: settleReport.url(args, options),
    method: 'post',
})

settleReport.form = settleReportForm

const documents = {
    panel: Object.assign(panel, panel),
    reportPanel: Object.assign(reportPanel, reportPanel),
    library: Object.assign(library, library),
    document: Object.assign(document, document),
    documentHistory: Object.assign(documentHistory, documentHistory),
    documentLinks: Object.assign(documentLinks, documentLinks),
    documentDetails: Object.assign(documentDetails, documentDetails),
    reportLinks: Object.assign(reportLinks, reportLinks),
    reportDetails: Object.assign(reportDetails, reportDetails),
    revision: Object.assign(revision, revision),
    report: Object.assign(report, report),
    createDocument: Object.assign(createDocument, createDocument),
    createReport: Object.assign(createReport, createReport),
    openDocument: Object.assign(openDocument, openDocument),
    saveDraft: Object.assign(saveDraft, saveDraft),
    closeDraft: Object.assign(closeDraft, closeDraft),
    settleDocument: Object.assign(settleDocument, settleDocument),
    recoverDraft: Object.assign(recoverDraft, recoverDraft),
    requestFeedback: Object.assign(requestFeedback, requestFeedback),
    settleReport: Object.assign(settleReport, settleReport),
}

export default documents