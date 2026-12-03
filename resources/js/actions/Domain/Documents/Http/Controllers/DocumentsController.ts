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
* @see \Domain\Documents\Http\Controllers\DocumentsController::revision
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:39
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
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:39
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
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:39
* @route '/documents/docs/{document}/revisions/{revision}'
*/
revision.get = (args: { document: string | number, revision: string | number } | [document: string | number, revision: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: revision.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::revision
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:39
* @route '/documents/docs/{document}/revisions/{revision}'
*/
revision.head = (args: { document: string | number, revision: string | number } | [document: string | number, revision: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: revision.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::revision
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:39
* @route '/documents/docs/{document}/revisions/{revision}'
*/
const revisionForm = (args: { document: string | number, revision: string | number } | [document: string | number, revision: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: revision.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::revision
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:39
* @route '/documents/docs/{document}/revisions/{revision}'
*/
revisionForm.get = (args: { document: string | number, revision: string | number } | [document: string | number, revision: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: revision.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::revision
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:39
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
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:34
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
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:34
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
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:34
* @route '/documents/reports/{report}'
*/
report.get = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: report.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:34
* @route '/documents/reports/{report}'
*/
report.head = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: report.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:34
* @route '/documents/reports/{report}'
*/
const reportForm = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: report.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:34
* @route '/documents/reports/{report}'
*/
reportForm.get = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: report.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:34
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

const DocumentsController = { index, document, revision, report }

export default DocumentsController