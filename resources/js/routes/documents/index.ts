import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::library
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:20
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
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:20
* @route '/documents'
*/
library.url = (options?: RouteQueryOptions) => {
    return library.definition.url + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::library
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:20
* @route '/documents'
*/
library.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: library.url(options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::library
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:20
* @route '/documents'
*/
library.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: library.url(options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::library
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:20
* @route '/documents'
*/
const libraryForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: library.url(options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::library
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:20
* @route '/documents'
*/
libraryForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: library.url(options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::library
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:20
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
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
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
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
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
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}'
*/
document.get = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: document.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}'
*/
document.head = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: document.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}'
*/
const documentForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: document.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}'
*/
documentForm.get = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: document.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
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
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentTab
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}/{tab}'
*/
export const documentTab = (args: { document: string | number, tab: string | number } | [document: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: documentTab.url(args, options),
    method: 'get',
})

documentTab.definition = {
    methods: ["get","head"],
    url: '/documents/docs/{document}/{tab}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentTab
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}/{tab}'
*/
documentTab.url = (args: { document: string | number, tab: string | number } | [document: string | number, tab: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            document: args[0],
            tab: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        document: args.document,
        tab: args.tab,
    }

    return documentTab.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace('{tab}', parsedArgs.tab.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentTab
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}/{tab}'
*/
documentTab.get = (args: { document: string | number, tab: string | number } | [document: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: documentTab.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentTab
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}/{tab}'
*/
documentTab.head = (args: { document: string | number, tab: string | number } | [document: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: documentTab.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentTab
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}/{tab}'
*/
const documentTabForm = (args: { document: string | number, tab: string | number } | [document: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: documentTab.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentTab
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}/{tab}'
*/
documentTabForm.get = (args: { document: string | number, tab: string | number } | [document: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: documentTab.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::documentTab
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}/{tab}'
*/
documentTabForm.head = (args: { document: string | number, tab: string | number } | [document: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: documentTab.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

documentTab.form = documentTabForm

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportTab
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}/{tab}'
*/
export const reportTab = (args: { report: string | number, tab: string | number } | [report: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: reportTab.url(args, options),
    method: 'get',
})

reportTab.definition = {
    methods: ["get","head"],
    url: '/documents/reports/{report}/{tab}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportTab
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}/{tab}'
*/
reportTab.url = (args: { report: string | number, tab: string | number } | [report: string | number, tab: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            report: args[0],
            tab: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        report: args.report,
        tab: args.tab,
    }

    return reportTab.definition.url
            .replace('{report}', parsedArgs.report.toString())
            .replace('{tab}', parsedArgs.tab.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportTab
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}/{tab}'
*/
reportTab.get = (args: { report: string | number, tab: string | number } | [report: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: reportTab.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportTab
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}/{tab}'
*/
reportTab.head = (args: { report: string | number, tab: string | number } | [report: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: reportTab.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportTab
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}/{tab}'
*/
const reportTabForm = (args: { report: string | number, tab: string | number } | [report: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reportTab.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportTab
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}/{tab}'
*/
reportTabForm.get = (args: { report: string | number, tab: string | number } | [report: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reportTab.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::reportTab
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}/{tab}'
*/
reportTabForm.head = (args: { report: string | number, tab: string | number } | [report: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: reportTab.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

reportTab.form = reportTabForm

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::revision
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:35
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
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:35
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
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:35
* @route '/documents/docs/{document}/revisions/{revision}'
*/
revision.get = (args: { document: string | number, revision: string | number } | [document: string | number, revision: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: revision.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::revision
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:35
* @route '/documents/docs/{document}/revisions/{revision}'
*/
revision.head = (args: { document: string | number, revision: string | number } | [document: string | number, revision: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: revision.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::revision
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:35
* @route '/documents/docs/{document}/revisions/{revision}'
*/
const revisionForm = (args: { document: string | number, revision: string | number } | [document: string | number, revision: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: revision.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::revision
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:35
* @route '/documents/docs/{document}/revisions/{revision}'
*/
revisionForm.get = (args: { document: string | number, revision: string | number } | [document: string | number, revision: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: revision.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::revision
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:35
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
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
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
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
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
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}'
*/
report.get = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: report.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}'
*/
report.head = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: report.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}'
*/
const reportForm = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: report.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}'
*/
reportForm.get = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: report.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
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
* @see \Domain\Documents\Http\Controllers\AskDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/AskDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
export const askFeedback = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: askFeedback.url(args, options),
    method: 'post',
})

askFeedback.definition = {
    methods: ["post"],
    url: '/documents/docs/{document}/feedback',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\AskDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/AskDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
askFeedback.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return askFeedback.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\AskDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/AskDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
askFeedback.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: askFeedback.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\AskDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/AskDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
const askFeedbackForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: askFeedback.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\AskDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/AskDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
askFeedbackForm.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: askFeedback.url(args, options),
    method: 'post',
})

askFeedback.form = askFeedbackForm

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
    library: Object.assign(library, library),
    document: Object.assign(document, document),
    documentTab: Object.assign(documentTab, documentTab),
    reportTab: Object.assign(reportTab, reportTab),
    revision: Object.assign(revision, revision),
    report: Object.assign(report, report),
    createDocument: Object.assign(createDocument, createDocument),
    createReport: Object.assign(createReport, createReport),
    openDocument: Object.assign(openDocument, openDocument),
    saveDraft: Object.assign(saveDraft, saveDraft),
    closeDraft: Object.assign(closeDraft, closeDraft),
    settleDocument: Object.assign(settleDocument, settleDocument),
    recoverDraft: Object.assign(recoverDraft, recoverDraft),
    askFeedback: Object.assign(askFeedback, askFeedback),
    settleReport: Object.assign(settleReport, settleReport),
}

export default documents