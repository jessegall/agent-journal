import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Documents\Http\Pages\DocumentsIndexPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentsIndexPage.php:38
* @route '/documents'
*/
const DocumentsIndexPage = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: DocumentsIndexPage.url(options),
    method: 'get',
})

DocumentsIndexPage.definition = {
    methods: ["get","head"],
    url: '/documents',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Pages\DocumentsIndexPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentsIndexPage.php:38
* @route '/documents'
*/
DocumentsIndexPage.url = (options?: RouteQueryOptions) => {
    return DocumentsIndexPage.definition.url + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Pages\DocumentsIndexPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentsIndexPage.php:38
* @route '/documents'
*/
DocumentsIndexPage.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: DocumentsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Pages\DocumentsIndexPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentsIndexPage.php:38
* @route '/documents'
*/
DocumentsIndexPage.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: DocumentsIndexPage.url(options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Pages\DocumentsIndexPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentsIndexPage.php:38
* @route '/documents'
*/
const DocumentsIndexPageForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: DocumentsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Pages\DocumentsIndexPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentsIndexPage.php:38
* @route '/documents'
*/
DocumentsIndexPageForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: DocumentsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Pages\DocumentsIndexPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentsIndexPage.php:38
* @route '/documents'
*/
DocumentsIndexPageForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: DocumentsIndexPage.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

DocumentsIndexPage.form = DocumentsIndexPageForm

export default DocumentsIndexPage