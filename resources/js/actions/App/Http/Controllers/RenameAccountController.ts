import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\RenameAccountController::__invoke
* @see app/Http/Controllers/RenameAccountController.php:20
* @route '/accounts/{account}'
*/
const RenameAccountController = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: RenameAccountController.url(args, options),
    method: 'patch',
})

RenameAccountController.definition = {
    methods: ["patch"],
    url: '/accounts/{account}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Http\Controllers\RenameAccountController::__invoke
* @see app/Http/Controllers/RenameAccountController.php:20
* @route '/accounts/{account}'
*/
RenameAccountController.url = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RenameAccountController.definition.url
            .replace('{account}', parsedArgs.account.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenameAccountController::__invoke
* @see app/Http/Controllers/RenameAccountController.php:20
* @route '/accounts/{account}'
*/
RenameAccountController.patch = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: RenameAccountController.url(args, options),
    method: 'patch',
})

/**
* @see \App\Http\Controllers\RenameAccountController::__invoke
* @see app/Http/Controllers/RenameAccountController.php:20
* @route '/accounts/{account}'
*/
const RenameAccountControllerForm = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RenameAccountController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RenameAccountController::__invoke
* @see app/Http/Controllers/RenameAccountController.php:20
* @route '/accounts/{account}'
*/
RenameAccountControllerForm.patch = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RenameAccountController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

RenameAccountController.form = RenameAccountControllerForm

export default RenameAccountController