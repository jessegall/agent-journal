import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenSetupController::__invoke
* @route '/setup/github/account'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/setup/github/account',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenSetupController::__invoke
* @route '/setup/github/account'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenSetupController::__invoke
* @route '/setup/github/account'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ChooseGithubAccountSetupController::__invoke
* @route '/setup/github/account/{integration}'
*/
export const choose = (args: { integration: string | number | { id: string | number } } | [integration: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: choose.url(args, options),
    method: 'post',
})

choose.definition = {
    methods: ["post"],
    url: '/setup/github/account/{integration}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ChooseGithubAccountSetupController::__invoke
* @route '/setup/github/account/{integration}'
*/
choose.url = (args: { integration: string | number | { id: string | number } } | [integration: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { integration: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { integration: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            integration: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        integration: typeof args.integration === 'object'
        ? args.integration.id
        : args.integration,
    }

    return choose.definition.url
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ChooseGithubAccountSetupController::__invoke
* @route '/setup/github/account/{integration}'
*/
choose.post = (args: { integration: string | number | { id: string | number } } | [integration: string | number | { id: string | number } ] | string | number | { id: string | number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: choose.url(args, options),
    method: 'post',
})

