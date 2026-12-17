import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ChooseGithubAccountSetupController::__invoke
* @route '/projects/add/github/accounts/{integration}'
*/
const ChooseGithubAccountSetupController = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ChooseGithubAccountSetupController.url(args, options),
    method: 'get',
})

ChooseGithubAccountSetupController.definition = {
    methods: ["get","head"],
    url: '/projects/add/github/accounts/{integration}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\ChooseGithubAccountSetupController::__invoke
* @route '/projects/add/github/accounts/{integration}'
*/
ChooseGithubAccountSetupController.url = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ChooseGithubAccountSetupController.definition.url
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ChooseGithubAccountSetupController::__invoke
* @route '/projects/add/github/accounts/{integration}'
*/
ChooseGithubAccountSetupController.get = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ChooseGithubAccountSetupController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\ChooseGithubAccountSetupController::__invoke
* @route '/projects/add/github/accounts/{integration}'
*/
ChooseGithubAccountSetupController.head = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ChooseGithubAccountSetupController.url(args, options),
    method: 'head',
})

export default ChooseGithubAccountSetupController