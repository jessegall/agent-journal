import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ChooseGithubAccountSetupController::__invoke
* @route '/projects/add/github/accounts/{integration}'
*/
export const choose = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: choose.url(args, options),
    method: 'get',
})

choose.definition = {
    methods: ["get","head"],
    url: '/projects/add/github/accounts/{integration}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\ChooseGithubAccountSetupController::__invoke
* @route '/projects/add/github/accounts/{integration}'
*/
choose.url = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { integration: args }
    }

    if (Array.isArray(args)) {
        args = {
            integration: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        integration: args.integration,
    }

    return choose.definition.url
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ChooseGithubAccountSetupController::__invoke
* @route '/projects/add/github/accounts/{integration}'
*/
choose.get = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: choose.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\ChooseGithubAccountSetupController::__invoke
* @route '/projects/add/github/accounts/{integration}'
*/
choose.head = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: choose.url(args, options),
    method: 'head',
})

