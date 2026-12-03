import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see app/Http/Controllers/AccountsController.php:31
* @route '/accounts'
*/
const AccountsController577f898b9efe99e2813f63fd231bd8c7 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AccountsController577f898b9efe99e2813f63fd231bd8c7.url(options),
    method: 'get',
})

AccountsController577f898b9efe99e2813f63fd231bd8c7.definition = {
    methods: ["get","head"],
    url: '/accounts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see app/Http/Controllers/AccountsController.php:31
* @route '/accounts'
*/
AccountsController577f898b9efe99e2813f63fd231bd8c7.url = (options?: RouteQueryOptions) => {
    return AccountsController577f898b9efe99e2813f63fd231bd8c7.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see app/Http/Controllers/AccountsController.php:31
* @route '/accounts'
*/
AccountsController577f898b9efe99e2813f63fd231bd8c7.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AccountsController577f898b9efe99e2813f63fd231bd8c7.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see app/Http/Controllers/AccountsController.php:31
* @route '/accounts'
*/
AccountsController577f898b9efe99e2813f63fd231bd8c7.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AccountsController577f898b9efe99e2813f63fd231bd8c7.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see app/Http/Controllers/AccountsController.php:31
* @route '/accounts'
*/
const AccountsController577f898b9efe99e2813f63fd231bd8c7Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AccountsController577f898b9efe99e2813f63fd231bd8c7.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see app/Http/Controllers/AccountsController.php:31
* @route '/accounts'
*/
AccountsController577f898b9efe99e2813f63fd231bd8c7Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AccountsController577f898b9efe99e2813f63fd231bd8c7.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see app/Http/Controllers/AccountsController.php:31
* @route '/accounts'
*/
AccountsController577f898b9efe99e2813f63fd231bd8c7Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AccountsController577f898b9efe99e2813f63fd231bd8c7.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

AccountsController577f898b9efe99e2813f63fd231bd8c7.form = AccountsController577f898b9efe99e2813f63fd231bd8c7Form
/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see app/Http/Controllers/AccountsController.php:31
* @route '/accounts/{account}'
*/
const AccountsControllere130108836210f9a67d38ae76f50612b = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AccountsControllere130108836210f9a67d38ae76f50612b.url(args, options),
    method: 'get',
})

AccountsControllere130108836210f9a67d38ae76f50612b.definition = {
    methods: ["get","head"],
    url: '/accounts/{account}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see app/Http/Controllers/AccountsController.php:31
* @route '/accounts/{account}'
*/
AccountsControllere130108836210f9a67d38ae76f50612b.url = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return AccountsControllere130108836210f9a67d38ae76f50612b.definition.url
            .replace('{account}', parsedArgs.account.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see app/Http/Controllers/AccountsController.php:31
* @route '/accounts/{account}'
*/
AccountsControllere130108836210f9a67d38ae76f50612b.get = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AccountsControllere130108836210f9a67d38ae76f50612b.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see app/Http/Controllers/AccountsController.php:31
* @route '/accounts/{account}'
*/
AccountsControllere130108836210f9a67d38ae76f50612b.head = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AccountsControllere130108836210f9a67d38ae76f50612b.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see app/Http/Controllers/AccountsController.php:31
* @route '/accounts/{account}'
*/
const AccountsControllere130108836210f9a67d38ae76f50612bForm = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AccountsControllere130108836210f9a67d38ae76f50612b.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see app/Http/Controllers/AccountsController.php:31
* @route '/accounts/{account}'
*/
AccountsControllere130108836210f9a67d38ae76f50612bForm.get = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AccountsControllere130108836210f9a67d38ae76f50612b.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see app/Http/Controllers/AccountsController.php:31
* @route '/accounts/{account}'
*/
AccountsControllere130108836210f9a67d38ae76f50612bForm.head = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AccountsControllere130108836210f9a67d38ae76f50612b.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

AccountsControllere130108836210f9a67d38ae76f50612b.form = AccountsControllere130108836210f9a67d38ae76f50612bForm

/**
* Multiple routes resolve to \App\Http\Controllers\AccountsController::AccountsController, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `AccountsController['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
const AccountsController = {
    '/accounts': AccountsController577f898b9efe99e2813f63fd231bd8c7,
    '/accounts/{account}': AccountsControllere130108836210f9a67d38ae76f50612b,
}

export default AccountsController