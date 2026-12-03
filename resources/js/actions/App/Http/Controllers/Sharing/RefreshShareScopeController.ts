import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Sharing\RefreshShareScopeController::__invoke
* @see app/Http/Controllers/Sharing/RefreshShareScopeController.php:19
* @route '/sharing/shares/{share}/scope'
*/
const RefreshShareScopeController = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RefreshShareScopeController.url(args, options),
    method: 'post',
})

RefreshShareScopeController.definition = {
    methods: ["post"],
    url: '/sharing/shares/{share}/scope',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Sharing\RefreshShareScopeController::__invoke
* @see app/Http/Controllers/Sharing/RefreshShareScopeController.php:19
* @route '/sharing/shares/{share}/scope'
*/
RefreshShareScopeController.url = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RefreshShareScopeController.definition.url
            .replace('{share}', parsedArgs.share.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\RefreshShareScopeController::__invoke
* @see app/Http/Controllers/Sharing/RefreshShareScopeController.php:19
* @route '/sharing/shares/{share}/scope'
*/
RefreshShareScopeController.post = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RefreshShareScopeController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\RefreshShareScopeController::__invoke
* @see app/Http/Controllers/Sharing/RefreshShareScopeController.php:19
* @route '/sharing/shares/{share}/scope'
*/
const RefreshShareScopeControllerForm = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RefreshShareScopeController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\RefreshShareScopeController::__invoke
* @see app/Http/Controllers/Sharing/RefreshShareScopeController.php:19
* @route '/sharing/shares/{share}/scope'
*/
RefreshShareScopeControllerForm.post = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RefreshShareScopeController.url(args, options),
    method: 'post',
})

RefreshShareScopeController.form = RefreshShareScopeControllerForm

export default RefreshShareScopeController