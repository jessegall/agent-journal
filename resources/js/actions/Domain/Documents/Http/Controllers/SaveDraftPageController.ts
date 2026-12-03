import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Documents\Http\Controllers\SaveDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SaveDraftPageController.php:20
* @route '/documents/docs/{document}/save'
*/
const SaveDraftPageController = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveDraftPageController.url(args, options),
    method: 'post',
})

SaveDraftPageController.definition = {
    methods: ["post"],
    url: '/documents/docs/{document}/save',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\SaveDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SaveDraftPageController.php:20
* @route '/documents/docs/{document}/save'
*/
SaveDraftPageController.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return SaveDraftPageController.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\SaveDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SaveDraftPageController.php:20
* @route '/documents/docs/{document}/save'
*/
SaveDraftPageController.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveDraftPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\SaveDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SaveDraftPageController.php:20
* @route '/documents/docs/{document}/save'
*/
const SaveDraftPageControllerForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveDraftPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\SaveDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/SaveDraftPageController.php:20
* @route '/documents/docs/{document}/save'
*/
SaveDraftPageControllerForm.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveDraftPageController.url(args, options),
    method: 'post',
})

SaveDraftPageController.form = SaveDraftPageControllerForm

export default SaveDraftPageController