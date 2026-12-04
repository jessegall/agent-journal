import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::index
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:20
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
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:20
* @route '/documents'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::index
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:20
* @route '/documents'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::index
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:20
* @route '/documents'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::index
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:20
* @route '/documents'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::index
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:20
* @route '/documents'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::index
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:20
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
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}'
*/
const document1d5399439b05dd7ba3a31939ac647885 = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: document1d5399439b05dd7ba3a31939ac647885.url(args, options),
    method: 'get',
})

document1d5399439b05dd7ba3a31939ac647885.definition = {
    methods: ["get","head"],
    url: '/documents/docs/{document}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}'
*/
document1d5399439b05dd7ba3a31939ac647885.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return document1d5399439b05dd7ba3a31939ac647885.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}'
*/
document1d5399439b05dd7ba3a31939ac647885.get = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: document1d5399439b05dd7ba3a31939ac647885.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}'
*/
document1d5399439b05dd7ba3a31939ac647885.head = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: document1d5399439b05dd7ba3a31939ac647885.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}'
*/
const document1d5399439b05dd7ba3a31939ac647885Form = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: document1d5399439b05dd7ba3a31939ac647885.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}'
*/
document1d5399439b05dd7ba3a31939ac647885Form.get = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: document1d5399439b05dd7ba3a31939ac647885.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}'
*/
document1d5399439b05dd7ba3a31939ac647885Form.head = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: document1d5399439b05dd7ba3a31939ac647885.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

document1d5399439b05dd7ba3a31939ac647885.form = document1d5399439b05dd7ba3a31939ac647885Form
/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}/{tab}'
*/
const document94d8b449e5eaad6143540ecfc195a042 = (args: { document: string | number, tab: string | number } | [document: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: document94d8b449e5eaad6143540ecfc195a042.url(args, options),
    method: 'get',
})

document94d8b449e5eaad6143540ecfc195a042.definition = {
    methods: ["get","head"],
    url: '/documents/docs/{document}/{tab}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}/{tab}'
*/
document94d8b449e5eaad6143540ecfc195a042.url = (args: { document: string | number, tab: string | number } | [document: string | number, tab: string | number ], options?: RouteQueryOptions) => {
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

    return document94d8b449e5eaad6143540ecfc195a042.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace('{tab}', parsedArgs.tab.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}/{tab}'
*/
document94d8b449e5eaad6143540ecfc195a042.get = (args: { document: string | number, tab: string | number } | [document: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: document94d8b449e5eaad6143540ecfc195a042.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}/{tab}'
*/
document94d8b449e5eaad6143540ecfc195a042.head = (args: { document: string | number, tab: string | number } | [document: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: document94d8b449e5eaad6143540ecfc195a042.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}/{tab}'
*/
const document94d8b449e5eaad6143540ecfc195a042Form = (args: { document: string | number, tab: string | number } | [document: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: document94d8b449e5eaad6143540ecfc195a042.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}/{tab}'
*/
document94d8b449e5eaad6143540ecfc195a042Form.get = (args: { document: string | number, tab: string | number } | [document: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: document94d8b449e5eaad6143540ecfc195a042.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::document
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:25
* @route '/documents/docs/{document}/{tab}'
*/
document94d8b449e5eaad6143540ecfc195a042Form.head = (args: { document: string | number, tab: string | number } | [document: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: document94d8b449e5eaad6143540ecfc195a042.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

document94d8b449e5eaad6143540ecfc195a042.form = document94d8b449e5eaad6143540ecfc195a042Form

/**
* Multiple routes resolve to \Domain\Documents\Http\Controllers\DocumentsController::document, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `document['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
export const document = {
    '/documents/docs/{document}': document1d5399439b05dd7ba3a31939ac647885,
    '/documents/docs/{document}/{tab}': document94d8b449e5eaad6143540ecfc195a042,
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}/{tab}'
*/
const report2d79a401958ef9a0d35e97711d638a89 = (args: { report: string | number, tab: string | number } | [report: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: report2d79a401958ef9a0d35e97711d638a89.url(args, options),
    method: 'get',
})

report2d79a401958ef9a0d35e97711d638a89.definition = {
    methods: ["get","head"],
    url: '/documents/reports/{report}/{tab}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}/{tab}'
*/
report2d79a401958ef9a0d35e97711d638a89.url = (args: { report: string | number, tab: string | number } | [report: string | number, tab: string | number ], options?: RouteQueryOptions) => {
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

    return report2d79a401958ef9a0d35e97711d638a89.definition.url
            .replace('{report}', parsedArgs.report.toString())
            .replace('{tab}', parsedArgs.tab.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}/{tab}'
*/
report2d79a401958ef9a0d35e97711d638a89.get = (args: { report: string | number, tab: string | number } | [report: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: report2d79a401958ef9a0d35e97711d638a89.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}/{tab}'
*/
report2d79a401958ef9a0d35e97711d638a89.head = (args: { report: string | number, tab: string | number } | [report: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: report2d79a401958ef9a0d35e97711d638a89.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}/{tab}'
*/
const report2d79a401958ef9a0d35e97711d638a89Form = (args: { report: string | number, tab: string | number } | [report: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: report2d79a401958ef9a0d35e97711d638a89.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}/{tab}'
*/
report2d79a401958ef9a0d35e97711d638a89Form.get = (args: { report: string | number, tab: string | number } | [report: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: report2d79a401958ef9a0d35e97711d638a89.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}/{tab}'
*/
report2d79a401958ef9a0d35e97711d638a89Form.head = (args: { report: string | number, tab: string | number } | [report: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: report2d79a401958ef9a0d35e97711d638a89.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

report2d79a401958ef9a0d35e97711d638a89.form = report2d79a401958ef9a0d35e97711d638a89Form
/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}'
*/
const report473d2330e76a76f3442ad11d5a1ea4d8 = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: report473d2330e76a76f3442ad11d5a1ea4d8.url(args, options),
    method: 'get',
})

report473d2330e76a76f3442ad11d5a1ea4d8.definition = {
    methods: ["get","head"],
    url: '/documents/reports/{report}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}'
*/
report473d2330e76a76f3442ad11d5a1ea4d8.url = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return report473d2330e76a76f3442ad11d5a1ea4d8.definition.url
            .replace('{report}', parsedArgs.report.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}'
*/
report473d2330e76a76f3442ad11d5a1ea4d8.get = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: report473d2330e76a76f3442ad11d5a1ea4d8.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}'
*/
report473d2330e76a76f3442ad11d5a1ea4d8.head = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: report473d2330e76a76f3442ad11d5a1ea4d8.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}'
*/
const report473d2330e76a76f3442ad11d5a1ea4d8Form = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: report473d2330e76a76f3442ad11d5a1ea4d8.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}'
*/
report473d2330e76a76f3442ad11d5a1ea4d8Form.get = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: report473d2330e76a76f3442ad11d5a1ea4d8.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Controllers\DocumentsController::report
* @see domain/Documents/src/Http/Controllers/DocumentsController.php:30
* @route '/documents/reports/{report}'
*/
report473d2330e76a76f3442ad11d5a1ea4d8Form.head = (args: { report: string | number } | [report: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: report473d2330e76a76f3442ad11d5a1ea4d8.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

report473d2330e76a76f3442ad11d5a1ea4d8.form = report473d2330e76a76f3442ad11d5a1ea4d8Form

/**
* Multiple routes resolve to \Domain\Documents\Http\Controllers\DocumentsController::report, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `report['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
export const report = {
    '/documents/reports/{report}/{tab}': report2d79a401958ef9a0d35e97711d638a89,
    '/documents/reports/{report}': report473d2330e76a76f3442ad11d5a1ea4d8,
}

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

const DocumentsController = { index, document, report, revision }

export default DocumentsController