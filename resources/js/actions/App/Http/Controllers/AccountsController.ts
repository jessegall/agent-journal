import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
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
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts'
*/
AccountsController577f898b9efe99e2813f63fd231bd8c7.url = (options?: RouteQueryOptions) => {
    return AccountsController577f898b9efe99e2813f63fd231bd8c7.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts'
*/
AccountsController577f898b9efe99e2813f63fd231bd8c7.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AccountsController577f898b9efe99e2813f63fd231bd8c7.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts'
*/
AccountsController577f898b9efe99e2813f63fd231bd8c7.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AccountsController577f898b9efe99e2813f63fd231bd8c7.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts'
*/
const AccountsController577f898b9efe99e2813f63fd231bd8c7Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AccountsController577f898b9efe99e2813f63fd231bd8c7.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts'
*/
AccountsController577f898b9efe99e2813f63fd231bd8c7Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AccountsController577f898b9efe99e2813f63fd231bd8c7.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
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
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts/new'
*/
const AccountsController8c41b579da968b1c9a31e5c68bfe7bfb = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AccountsController8c41b579da968b1c9a31e5c68bfe7bfb.url(options),
    method: 'get',
})

AccountsController8c41b579da968b1c9a31e5c68bfe7bfb.definition = {
    methods: ["get","head"],
    url: '/accounts/new',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts/new'
*/
AccountsController8c41b579da968b1c9a31e5c68bfe7bfb.url = (options?: RouteQueryOptions) => {
    return AccountsController8c41b579da968b1c9a31e5c68bfe7bfb.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts/new'
*/
AccountsController8c41b579da968b1c9a31e5c68bfe7bfb.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AccountsController8c41b579da968b1c9a31e5c68bfe7bfb.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts/new'
*/
AccountsController8c41b579da968b1c9a31e5c68bfe7bfb.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AccountsController8c41b579da968b1c9a31e5c68bfe7bfb.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts/new'
*/
const AccountsController8c41b579da968b1c9a31e5c68bfe7bfbForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AccountsController8c41b579da968b1c9a31e5c68bfe7bfb.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts/new'
*/
AccountsController8c41b579da968b1c9a31e5c68bfe7bfbForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AccountsController8c41b579da968b1c9a31e5c68bfe7bfb.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts/new'
*/
AccountsController8c41b579da968b1c9a31e5c68bfe7bfbForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AccountsController8c41b579da968b1c9a31e5c68bfe7bfb.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

AccountsController8c41b579da968b1c9a31e5c68bfe7bfb.form = AccountsController8c41b579da968b1c9a31e5c68bfe7bfbForm
/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts/{account}/sign-in-again'
*/
const AccountsController8972c2181a18514929b927f63f3ea621 = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AccountsController8972c2181a18514929b927f63f3ea621.url(args, options),
    method: 'get',
})

AccountsController8972c2181a18514929b927f63f3ea621.definition = {
    methods: ["get","head"],
    url: '/accounts/{account}/sign-in-again',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts/{account}/sign-in-again'
*/
AccountsController8972c2181a18514929b927f63f3ea621.url = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return AccountsController8972c2181a18514929b927f63f3ea621.definition.url
            .replace('{account}', parsedArgs.account.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts/{account}/sign-in-again'
*/
AccountsController8972c2181a18514929b927f63f3ea621.get = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AccountsController8972c2181a18514929b927f63f3ea621.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts/{account}/sign-in-again'
*/
AccountsController8972c2181a18514929b927f63f3ea621.head = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AccountsController8972c2181a18514929b927f63f3ea621.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts/{account}/sign-in-again'
*/
const AccountsController8972c2181a18514929b927f63f3ea621Form = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AccountsController8972c2181a18514929b927f63f3ea621.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts/{account}/sign-in-again'
*/
AccountsController8972c2181a18514929b927f63f3ea621Form.get = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AccountsController8972c2181a18514929b927f63f3ea621.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts/{account}/sign-in-again'
*/
AccountsController8972c2181a18514929b927f63f3ea621Form.head = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AccountsController8972c2181a18514929b927f63f3ea621.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

AccountsController8972c2181a18514929b927f63f3ea621.form = AccountsController8972c2181a18514929b927f63f3ea621Form
/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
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
* @see Http/Controllers/AccountsController.php:16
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
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts/{account}'
*/
AccountsControllere130108836210f9a67d38ae76f50612b.get = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AccountsControllere130108836210f9a67d38ae76f50612b.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts/{account}'
*/
AccountsControllere130108836210f9a67d38ae76f50612b.head = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AccountsControllere130108836210f9a67d38ae76f50612b.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts/{account}'
*/
const AccountsControllere130108836210f9a67d38ae76f50612bForm = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AccountsControllere130108836210f9a67d38ae76f50612b.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
* @route '/accounts/{account}'
*/
AccountsControllere130108836210f9a67d38ae76f50612bForm.get = (args: { account: string | number } | [account: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AccountsControllere130108836210f9a67d38ae76f50612b.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\AccountsController::__invoke
* @see Http/Controllers/AccountsController.php:16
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
    '/accounts/new': AccountsController8c41b579da968b1c9a31e5c68bfe7bfb,
    '/accounts/{account}/sign-in-again': AccountsController8972c2181a18514929b927f63f3ea621,
    '/accounts/{account}': AccountsControllere130108836210f9a67d38ae76f50612b,
}

export default AccountsController