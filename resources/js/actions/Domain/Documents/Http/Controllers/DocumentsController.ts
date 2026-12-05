import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::index
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:24
* @route '/documents'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/documents',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::index
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:24
* @route '/documents'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::index
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:24
* @route '/documents'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::index
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:24
* @route '/documents'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::index
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:24
* @route '/documents'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::index
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:24
* @route '/documents'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::index
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:24
* @route '/documents'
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

const DocumentsController = { index, document, documentHistory, documentLinks, documentDetails, reportLinks, reportDetails, revision, report }

export default DocumentsController