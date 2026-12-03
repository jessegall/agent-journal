import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Documents\Http\Controllers\CloseDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CloseDraftPageController.php:17
* @route '/documents/docs/{document}/close'
*/
const CloseDraftPageController = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CloseDraftPageController.url(args, options),
    method: 'post',
})

CloseDraftPageController.definition = {
    methods: ["post"],
    url: '/documents/docs/{document}/close',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\CloseDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CloseDraftPageController.php:17
* @route '/documents/docs/{document}/close'
*/
CloseDraftPageController.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return CloseDraftPageController.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\CloseDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CloseDraftPageController.php:17
* @route '/documents/docs/{document}/close'
*/
CloseDraftPageController.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CloseDraftPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\CloseDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CloseDraftPageController.php:17
* @route '/documents/docs/{document}/close'
*/
const CloseDraftPageControllerForm = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CloseDraftPageController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\CloseDraftPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CloseDraftPageController.php:17
* @route '/documents/docs/{document}/close'
*/
CloseDraftPageControllerForm.post = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CloseDraftPageController.url(args, options),
    method: 'post',
})

CloseDraftPageController.form = CloseDraftPageControllerForm

export default CloseDraftPageController