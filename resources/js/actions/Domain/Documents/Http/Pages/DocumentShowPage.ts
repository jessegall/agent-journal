import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Documents\Http\Pages\DocumentShowPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentShowPage.php:30
* @route '/documents/{document}'
*/
const DocumentShowPage = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: DocumentShowPage.url(args, options),
    method: 'get',
})

DocumentShowPage.definition = {
    methods: ["get","head"],
    url: '/documents/{document}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Pages\DocumentShowPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentShowPage.php:30
* @route '/documents/{document}'
*/
DocumentShowPage.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return DocumentShowPage.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Pages\DocumentShowPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentShowPage.php:30
* @route '/documents/{document}'
*/
DocumentShowPage.get = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: DocumentShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Pages\DocumentShowPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentShowPage.php:30
* @route '/documents/{document}'
*/
DocumentShowPage.head = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: DocumentShowPage.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Pages\DocumentShowPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentShowPage.php:30
* @route '/documents/{document}'
*/
const DocumentShowPageForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: DocumentShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Pages\DocumentShowPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentShowPage.php:30
* @route '/documents/{document}'
*/
DocumentShowPageForm.get = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: DocumentShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Pages\DocumentShowPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentShowPage.php:30
* @route '/documents/{document}'
*/
DocumentShowPageForm.head = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: DocumentShowPage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

DocumentShowPage.form = DocumentShowPageForm

export default DocumentShowPage