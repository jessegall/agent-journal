import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Documents\Http\Controllers\SettleDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleDocumentPageController.php:17
* @route '/documents/docs/{document}/settle'
*/
const SettleDocumentPageController = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SettleDocumentPageController.url(args, options),
    method: 'post',
})

SettleDocumentPageController.definition = {
    methods: ["post"],
    url: '/documents/docs/{document}/settle',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\SettleDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleDocumentPageController.php:17
* @route '/documents/docs/{document}/settle'
*/
SettleDocumentPageController.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return SettleDocumentPageController.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\SettleDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleDocumentPageController.php:17
* @route '/documents/docs/{document}/settle'
*/
SettleDocumentPageController.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SettleDocumentPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\SettleDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleDocumentPageController.php:17
* @route '/documents/docs/{document}/settle'
*/
const SettleDocumentPageControllerForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SettleDocumentPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\SettleDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SettleDocumentPageController.php:17
* @route '/documents/docs/{document}/settle'
*/
SettleDocumentPageControllerForm.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SettleDocumentPageController.url(args, options),
    method: 'post',
})

SettleDocumentPageController.form = SettleDocumentPageControllerForm

export default SettleDocumentPageController