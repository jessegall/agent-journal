import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Documents\Http\Controllers\RecoverDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RecoverDocumentPageController.php:17
* @route '/documents/docs/{document}/recover'
*/
const RecoverDocumentPageController = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RecoverDocumentPageController.url(args, options),
    method: 'post',
})

RecoverDocumentPageController.definition = {
    methods: ["post"],
    url: '/documents/docs/{document}/recover',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\RecoverDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RecoverDocumentPageController.php:17
* @route '/documents/docs/{document}/recover'
*/
RecoverDocumentPageController.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RecoverDocumentPageController.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\RecoverDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RecoverDocumentPageController.php:17
* @route '/documents/docs/{document}/recover'
*/
RecoverDocumentPageController.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RecoverDocumentPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\RecoverDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RecoverDocumentPageController.php:17
* @route '/documents/docs/{document}/recover'
*/
const RecoverDocumentPageControllerForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RecoverDocumentPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\RecoverDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RecoverDocumentPageController.php:17
* @route '/documents/docs/{document}/recover'
*/
RecoverDocumentPageControllerForm.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RecoverDocumentPageController.url(args, options),
    method: 'post',
})

RecoverDocumentPageController.form = RecoverDocumentPageControllerForm

export default RecoverDocumentPageController