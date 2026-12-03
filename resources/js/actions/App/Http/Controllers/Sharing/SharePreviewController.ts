import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Sharing\SharePreviewController::__invoke
* @see app/Http/Controllers/Sharing/SharePreviewController.php:21
* @route '/sharing/{reference}/previews'
*/
const SharePreviewController = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SharePreviewController.url(args, options),
    method: 'post',
})

SharePreviewController.definition = {
    methods: ["post"],
    url: '/sharing/{reference}/previews',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Sharing\SharePreviewController::__invoke
* @see app/Http/Controllers/Sharing/SharePreviewController.php:21
* @route '/sharing/{reference}/previews'
*/
SharePreviewController.url = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { reference: args }
    }

    if (Array.isArray(args)) {
        args = {
            reference: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        reference: args.reference,
    }

    return SharePreviewController.definition.url
            .replace('{reference}', parsedArgs.reference.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\SharePreviewController::__invoke
* @see app/Http/Controllers/Sharing/SharePreviewController.php:21
* @route '/sharing/{reference}/previews'
*/
SharePreviewController.post = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SharePreviewController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\SharePreviewController::__invoke
* @see app/Http/Controllers/Sharing/SharePreviewController.php:21
* @route '/sharing/{reference}/previews'
*/
const SharePreviewControllerForm = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SharePreviewController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\SharePreviewController::__invoke
* @see app/Http/Controllers/Sharing/SharePreviewController.php:21
* @route '/sharing/{reference}/previews'
*/
SharePreviewControllerForm.post = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SharePreviewController.url(args, options),
    method: 'post',
})

SharePreviewController.form = SharePreviewControllerForm

export default SharePreviewController