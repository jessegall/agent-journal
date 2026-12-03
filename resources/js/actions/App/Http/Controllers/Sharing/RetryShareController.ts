import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Sharing\RetryShareController::__invoke
* @see app/Http/Controllers/Sharing/RetryShareController.php:20
* @route '/sharing/shares/{share}/retry'
*/
const RetryShareController = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RetryShareController.url(args, options),
    method: 'post',
})

RetryShareController.definition = {
    methods: ["post"],
    url: '/sharing/shares/{share}/retry',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Sharing\RetryShareController::__invoke
* @see app/Http/Controllers/Sharing/RetryShareController.php:20
* @route '/sharing/shares/{share}/retry'
*/
RetryShareController.url = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RetryShareController.definition.url
            .replace('{share}', parsedArgs.share.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\RetryShareController::__invoke
* @see app/Http/Controllers/Sharing/RetryShareController.php:20
* @route '/sharing/shares/{share}/retry'
*/
RetryShareController.post = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RetryShareController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\RetryShareController::__invoke
* @see app/Http/Controllers/Sharing/RetryShareController.php:20
* @route '/sharing/shares/{share}/retry'
*/
const RetryShareControllerForm = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RetryShareController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\RetryShareController::__invoke
* @see app/Http/Controllers/Sharing/RetryShareController.php:20
* @route '/sharing/shares/{share}/retry'
*/
RetryShareControllerForm.post = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RetryShareController.url(args, options),
    method: 'post',
})

RetryShareController.form = RetryShareControllerForm

export default RetryShareController