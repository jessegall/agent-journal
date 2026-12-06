import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\RemoveAccountController::__invoke
* @see app/Http/Controllers/RemoveAccountController.php:19
* @route '/accounts/{account}'
*/
const RemoveAccountController = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RemoveAccountController.url(args, options),
    method: 'delete',
})

RemoveAccountController.definition = {
    methods: ["delete"],
    url: '/accounts/{account}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\RemoveAccountController::__invoke
* @see app/Http/Controllers/RemoveAccountController.php:19
* @route '/accounts/{account}'
*/
RemoveAccountController.url = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RemoveAccountController.definition.url
            .replace('{account}', parsedArgs.account.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RemoveAccountController::__invoke
* @see app/Http/Controllers/RemoveAccountController.php:19
* @route '/accounts/{account}'
*/
RemoveAccountController.delete = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RemoveAccountController.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\RemoveAccountController::__invoke
* @see app/Http/Controllers/RemoveAccountController.php:19
* @route '/accounts/{account}'
*/
const RemoveAccountControllerForm = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveAccountController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RemoveAccountController::__invoke
* @see app/Http/Controllers/RemoveAccountController.php:19
* @route '/accounts/{account}'
*/
RemoveAccountControllerForm.delete = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveAccountController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

RemoveAccountController.form = RemoveAccountControllerForm

export default RemoveAccountController