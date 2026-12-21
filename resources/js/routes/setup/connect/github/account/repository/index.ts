import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ChooseGithubRepositorySetupController::__invoke
* @route '/setup/github/account/{integration}/repository'
*/
export const choose = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: choose.url(args, options),
    method: 'post',
})

choose.definition = {
    methods: ["post"],
    url: '/setup/github/account/{integration}/repository',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ChooseGithubRepositorySetupController::__invoke
* @route '/setup/github/account/{integration}/repository'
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
* @see \Domain\Integrations\Http\Controllers\ChooseGithubRepositorySetupController::__invoke
* @route '/setup/github/account/{integration}/repository'
*/
choose.post = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: choose.url(args, options),
    method: 'post',
})

