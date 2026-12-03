import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Documents\Http\Controllers\AskDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/AskDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
const AskDocumentFeedbackPageController = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AskDocumentFeedbackPageController.url(args, options),
    method: 'post',
})

AskDocumentFeedbackPageController.definition = {
    methods: ["post"],
    url: '/documents/docs/{document}/feedback',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\AskDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/AskDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
AskDocumentFeedbackPageController.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return AskDocumentFeedbackPageController.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\AskDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/AskDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
AskDocumentFeedbackPageController.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AskDocumentFeedbackPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\AskDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/AskDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
const AskDocumentFeedbackPageControllerForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: AskDocumentFeedbackPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\AskDocumentFeedbackPageController::__invoke
* @see domain/Documents/src/Http/Controllers/AskDocumentFeedbackPageController.php:25
* @route '/documents/docs/{document}/feedback'
*/
AskDocumentFeedbackPageControllerForm.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: AskDocumentFeedbackPageController.url(args, options),
    method: 'post',
})

AskDocumentFeedbackPageController.form = AskDocumentFeedbackPageControllerForm

export default AskDocumentFeedbackPageController