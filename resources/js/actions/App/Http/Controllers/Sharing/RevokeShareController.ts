import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Sharing\RevokeShareController::__invoke
* @see app/Http/Controllers/Sharing/RevokeShareController.php:20
* @route '/sharing/shares/{share}'
*/
const RevokeShareController = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RevokeShareController.url(args, options),
    method: 'delete',
})

RevokeShareController.definition = {
    methods: ["delete"],
    url: '/sharing/shares/{share}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Sharing\RevokeShareController::__invoke
* @see app/Http/Controllers/Sharing/RevokeShareController.php:20
* @route '/sharing/shares/{share}'
*/
RevokeShareController.url = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RevokeShareController.definition.url
            .replace('{share}', parsedArgs.share.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\RevokeShareController::__invoke
* @see app/Http/Controllers/Sharing/RevokeShareController.php:20
* @route '/sharing/shares/{share}'
*/
RevokeShareController.delete = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RevokeShareController.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Sharing\RevokeShareController::__invoke
* @see app/Http/Controllers/Sharing/RevokeShareController.php:20
* @route '/sharing/shares/{share}'
*/
const RevokeShareControllerForm = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RevokeShareController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\RevokeShareController::__invoke
* @see app/Http/Controllers/Sharing/RevokeShareController.php:20
* @route '/sharing/shares/{share}'
*/
RevokeShareControllerForm.delete = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RevokeShareController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

RevokeShareController.form = RevokeShareControllerForm

export default RevokeShareController