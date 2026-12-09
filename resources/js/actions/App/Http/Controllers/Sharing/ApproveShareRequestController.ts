import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Sharing\ApproveShareRequestController::__invoke
* @see app/Http/Controllers/Sharing/ApproveShareRequestController.php:19
* @route '/sharing/shares/{share}/approval'
*/
const ApproveShareRequestController = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApproveShareRequestController.url(args, options),
    method: 'post',
})

ApproveShareRequestController.definition = {
    methods: ["post"],
    url: '/sharing/shares/{share}/approval',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Sharing\ApproveShareRequestController::__invoke
* @see app/Http/Controllers/Sharing/ApproveShareRequestController.php:19
* @route '/sharing/shares/{share}/approval'
*/
ApproveShareRequestController.url = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ApproveShareRequestController.definition.url
            .replace('{share}', parsedArgs.share.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\ApproveShareRequestController::__invoke
* @see app/Http/Controllers/Sharing/ApproveShareRequestController.php:19
* @route '/sharing/shares/{share}/approval'
*/
ApproveShareRequestController.post = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApproveShareRequestController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\ApproveShareRequestController::__invoke
* @see app/Http/Controllers/Sharing/ApproveShareRequestController.php:19
* @route '/sharing/shares/{share}/approval'
*/
const ApproveShareRequestControllerForm = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ApproveShareRequestController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\ApproveShareRequestController::__invoke
* @see app/Http/Controllers/Sharing/ApproveShareRequestController.php:19
* @route '/sharing/shares/{share}/approval'
*/
ApproveShareRequestControllerForm.post = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ApproveShareRequestController.url(args, options),
    method: 'post',
})

ApproveShareRequestController.form = ApproveShareRequestControllerForm

export default ApproveShareRequestController