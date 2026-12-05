import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Documents\Http\Controllers\RequestDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RequestDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
const RequestDocumentFeedbackPageController = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestDocumentFeedbackPageController.url(args, options),
    method: 'post',
})

RequestDocumentFeedbackPageController.definition = {
    methods: ["post"],
    url: '/documents/docs/{document}/feedback',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\RequestDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RequestDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
RequestDocumentFeedbackPageController.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RequestDocumentFeedbackPageController.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\RequestDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RequestDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
RequestDocumentFeedbackPageController.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestDocumentFeedbackPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\RequestDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RequestDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
const RequestDocumentFeedbackPageControllerForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RequestDocumentFeedbackPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\RequestDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/RequestDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
RequestDocumentFeedbackPageControllerForm.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RequestDocumentFeedbackPageController.url(args, options),
    method: 'post',
})

RequestDocumentFeedbackPageController.form = RequestDocumentFeedbackPageControllerForm

export default RequestDocumentFeedbackPageController