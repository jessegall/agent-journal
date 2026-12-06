import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Sharing\RevealShareLinkController::__invoke
* @see app/Http/Controllers/Sharing/RevealShareLinkController.php:22
* @route '/sharing/shares/{share}/link'
*/
const RevealShareLinkController = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RevealShareLinkController.url(args, options),
    method: 'post',
})

RevealShareLinkController.definition = {
    methods: ["post"],
    url: '/sharing/shares/{share}/link',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Sharing\RevealShareLinkController::__invoke
* @see app/Http/Controllers/Sharing/RevealShareLinkController.php:22
* @route '/sharing/shares/{share}/link'
*/
RevealShareLinkController.url = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { share: args }
    }

    if (Array.isArray(args)) {
        args = {
            share: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        share: args.share,
    }

    return RevealShareLinkController.definition.url
            .replace('{share}', parsedArgs.share.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\RevealShareLinkController::__invoke
* @see app/Http/Controllers/Sharing/RevealShareLinkController.php:22
* @route '/sharing/shares/{share}/link'
*/
RevealShareLinkController.post = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RevealShareLinkController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\RevealShareLinkController::__invoke
* @see app/Http/Controllers/Sharing/RevealShareLinkController.php:22
* @route '/sharing/shares/{share}/link'
*/
const RevealShareLinkControllerForm = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RevealShareLinkController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\RevealShareLinkController::__invoke
* @see app/Http/Controllers/Sharing/RevealShareLinkController.php:22
* @route '/sharing/shares/{share}/link'
*/
RevealShareLinkControllerForm.post = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RevealShareLinkController.url(args, options),
    method: 'post',
})

RevealShareLinkController.form = RevealShareLinkControllerForm

export default RevealShareLinkController