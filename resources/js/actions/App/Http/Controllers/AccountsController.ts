import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\AccountsController::index
* @see app/Http/Controllers/AccountsController.php:18
* @route '/accounts'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/accounts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountsController::index
* @see app/Http/Controllers/AccountsController.php:18
* @route '/accounts'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountsController::index
* @see app/Http/Controllers/AccountsController.php:18
* @route '/accounts'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::index
* @see app/Http/Controllers/AccountsController.php:18
* @route '/accounts'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountsController::index
* @see app/Http/Controllers/AccountsController.php:18
* @route '/accounts'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::index
* @see app/Http/Controllers/AccountsController.php:18
* @route '/accounts'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::index
* @see app/Http/Controllers/AccountsController.php:18
* @route '/accounts'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\AccountsController::newMethod
* @see app/Http/Controllers/AccountsController.php:23
* @route '/accounts/new'
*/
export const newMethod = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: newMethod.url(options),
    method: 'get',
})

newMethod.definition = {
    methods: ["get","head"],
    url: '/accounts/new',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountsController::newMethod
* @see app/Http/Controllers/AccountsController.php:23
* @route '/accounts/new'
*/
newMethod.url = (options?: RouteQueryOptions) => {
    return newMethod.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountsController::newMethod
* @see app/Http/Controllers/AccountsController.php:23
* @route '/accounts/new'
*/
newMethod.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: newMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::newMethod
* @see app/Http/Controllers/AccountsController.php:23
* @route '/accounts/new'
*/
newMethod.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: newMethod.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountsController::newMethod
* @see app/Http/Controllers/AccountsController.php:23
* @route '/accounts/new'
*/
const newMethodForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::newMethod
* @see app/Http/Controllers/AccountsController.php:23
* @route '/accounts/new'
*/
newMethodForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newMethod.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::newMethod
* @see app/Http/Controllers/AccountsController.php:23
* @route '/accounts/new'
*/
newMethodForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: newMethod.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

newMethod.form = newMethodForm

/**
* @see \App\Http\Controllers\AccountsController::renewal
* @see app/Http/Controllers/AccountsController.php:28
* @route '/accounts/{account}/sign-in-again'
*/
export const renewal = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: renewal.url(args, options),
    method: 'get',
})

renewal.definition = {
    methods: ["get","head"],
    url: '/accounts/{account}/sign-in-again',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountsController::renewal
* @see app/Http/Controllers/AccountsController.php:28
* @route '/accounts/{account}/sign-in-again'
*/
renewal.url = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return renewal.definition.url
            .replace('{account}', parsedArgs.account.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountsController::renewal
* @see app/Http/Controllers/AccountsController.php:28
* @route '/accounts/{account}/sign-in-again'
*/
renewal.get = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: renewal.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::renewal
* @see app/Http/Controllers/AccountsController.php:28
* @route '/accounts/{account}/sign-in-again'
*/
renewal.head = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: renewal.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountsController::renewal
* @see app/Http/Controllers/AccountsController.php:28
* @route '/accounts/{account}/sign-in-again'
*/
const renewalForm = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: renewal.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::renewal
* @see app/Http/Controllers/AccountsController.php:28
* @route '/accounts/{account}/sign-in-again'
*/
renewalForm.get = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: renewal.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::renewal
* @see app/Http/Controllers/AccountsController.php:28
* @route '/accounts/{account}/sign-in-again'
*/
renewalForm.head = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: renewal.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

renewal.form = renewalForm

/**
* @see \App\Http\Controllers\AccountsController::account
* @see app/Http/Controllers/AccountsController.php:33
* @route '/accounts/{account}'
*/
export const account = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: account.url(args, options),
    method: 'get',
})

account.definition = {
    methods: ["get","head"],
    url: '/accounts/{account}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountsController::account
* @see app/Http/Controllers/AccountsController.php:33
* @route '/accounts/{account}'
*/
account.url = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return account.definition.url
            .replace('{account}', parsedArgs.account.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountsController::account
* @see app/Http/Controllers/AccountsController.php:33
* @route '/accounts/{account}'
*/
account.get = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: account.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::account
* @see app/Http/Controllers/AccountsController.php:33
* @route '/accounts/{account}'
*/
account.head = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: account.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountsController::account
* @see app/Http/Controllers/AccountsController.php:33
* @route '/accounts/{account}'
*/
const accountForm = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: account.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::account
* @see app/Http/Controllers/AccountsController.php:33
* @route '/accounts/{account}'
*/
accountForm.get = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: account.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::account
* @see app/Http/Controllers/AccountsController.php:33
* @route '/accounts/{account}'
*/
accountForm.head = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: account.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

account.form = accountForm

const AccountsController = { index, newMethod, renewal, account, new: newMethod }

export default AccountsController