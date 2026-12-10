import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Documents\Http\Pages\DocumentsIndexPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentsIndexPage.php:30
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
* @see \Domain\Documents\Http\Pages\DocumentsIndexPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentsIndexPage.php:30
* @route '/documents'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Pages\DocumentsIndexPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentsIndexPage.php:30
* @route '/documents'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Pages\DocumentsIndexPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentsIndexPage.php:30
* @route '/documents'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Pages\DocumentsIndexPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentsIndexPage.php:30
* @route '/documents'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Pages\DocumentsIndexPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentsIndexPage.php:30
* @route '/documents'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Pages\DocumentsIndexPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentsIndexPage.php:30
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
* @see \Domain\Documents\Http\Pages\DocumentShowPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentShowPage.php:30
* @route '/documents/{document}'
*/
export const show = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/documents/{document}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Documents\Http\Pages\DocumentShowPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentShowPage.php:30
* @route '/documents/{document}'
*/
show.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return show.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Pages\DocumentShowPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentShowPage.php:30
* @route '/documents/{document}'
*/
show.get = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Pages\DocumentShowPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentShowPage.php:30
* @route '/documents/{document}'
*/
show.head = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Documents\Http\Pages\DocumentShowPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentShowPage.php:30
* @route '/documents/{document}'
*/
const showForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Pages\DocumentShowPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentShowPage.php:30
* @route '/documents/{document}'
*/
showForm.get = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Documents\Http\Pages\DocumentShowPage::__invoke
* @see domain/Documents/src/Http/Pages/DocumentShowPage.php:30
* @route '/documents/{document}'
*/
showForm.head = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

const documents = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
}

export default documents