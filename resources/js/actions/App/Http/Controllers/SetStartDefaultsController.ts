import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\SetStartDefaultsController::__invoke
* @see app/Http/Controllers/SetStartDefaultsController.php:20
* @route '/accounts/{account}/start-defaults'
*/
const SetStartDefaultsController = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SetStartDefaultsController.url(args, options),
    method: 'post',
})

SetStartDefaultsController.definition = {
    methods: ["post"],
    url: '/accounts/{account}/start-defaults',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SetStartDefaultsController::__invoke
* @see app/Http/Controllers/SetStartDefaultsController.php:20
* @route '/accounts/{account}/start-defaults'
*/
SetStartDefaultsController.url = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { account: args }
    }

    if (Array.isArray(args)) {
        args = {
            account: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        account: args.account,
    }

    return SetStartDefaultsController.definition.url
            .replace('{account}', parsedArgs.account.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SetStartDefaultsController::__invoke
* @see app/Http/Controllers/SetStartDefaultsController.php:20
* @route '/accounts/{account}/start-defaults'
*/
SetStartDefaultsController.post = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SetStartDefaultsController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SetStartDefaultsController::__invoke
* @see app/Http/Controllers/SetStartDefaultsController.php:20
* @route '/accounts/{account}/start-defaults'
*/
const SetStartDefaultsControllerForm = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SetStartDefaultsController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SetStartDefaultsController::__invoke
* @see app/Http/Controllers/SetStartDefaultsController.php:20
* @route '/accounts/{account}/start-defaults'
*/
SetStartDefaultsControllerForm.post = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SetStartDefaultsController.url(args, options),
    method: 'post',
})

SetStartDefaultsController.form = SetStartDefaultsControllerForm

export default SetStartDefaultsController