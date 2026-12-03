import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Documents\Http\Controllers\OpenDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/OpenDocumentPageController.php:17
* @route '/documents/docs/{document}/open'
*/
const OpenDocumentPageController = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OpenDocumentPageController.url(args, options),
    method: 'post',
})

OpenDocumentPageController.definition = {
    methods: ["post"],
    url: '/documents/docs/{document}/open',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\OpenDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/OpenDocumentPageController.php:17
* @route '/documents/docs/{document}/open'
*/
OpenDocumentPageController.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return OpenDocumentPageController.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\OpenDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/OpenDocumentPageController.php:17
* @route '/documents/docs/{document}/open'
*/
OpenDocumentPageController.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OpenDocumentPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\OpenDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/OpenDocumentPageController.php:17
* @route '/documents/docs/{document}/open'
*/
const OpenDocumentPageControllerForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: OpenDocumentPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\OpenDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/OpenDocumentPageController.php:17
* @route '/documents/docs/{document}/open'
*/
OpenDocumentPageControllerForm.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: OpenDocumentPageController.url(args, options),
    method: 'post',
})

OpenDocumentPageController.form = OpenDocumentPageControllerForm

export default OpenDocumentPageController