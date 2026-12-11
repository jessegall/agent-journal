import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Documents\Http\Controllers\UpdateDocumentController::__invoke
* @see domain/Documents/src/Http/Controllers/UpdateDocumentController.php:27
* @route '/documents/{document}'
*/
const UpdateDocumentController = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateDocumentController.url(args, options),
    method: 'post',
})

UpdateDocumentController.definition = {
    methods: ["post"],
    url: '/documents/{document}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\UpdateDocumentController::__invoke
* @see domain/Documents/src/Http/Controllers/UpdateDocumentController.php:27
* @route '/documents/{document}'
*/
UpdateDocumentController.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return UpdateDocumentController.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\UpdateDocumentController::__invoke
* @see domain/Documents/src/Http/Controllers/UpdateDocumentController.php:27
* @route '/documents/{document}'
*/
UpdateDocumentController.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateDocumentController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\UpdateDocumentController::__invoke
* @see domain/Documents/src/Http/Controllers/UpdateDocumentController.php:27
* @route '/documents/{document}'
*/
const UpdateDocumentControllerForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateDocumentController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\UpdateDocumentController::__invoke
* @see domain/Documents/src/Http/Controllers/UpdateDocumentController.php:27
* @route '/documents/{document}'
*/
UpdateDocumentControllerForm.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateDocumentController.url(args, options),
    method: 'post',
})

UpdateDocumentController.form = UpdateDocumentControllerForm

export default UpdateDocumentController