import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ChooseGithubAccountSetupController::__invoke
* @route '/setup/github/account/{integration}'
*/
const ChooseGithubAccountSetupController = (args: { integration: string | { id: string } } | [integration: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseGithubAccountSetupController.url(args, options),
    method: 'post',
})

ChooseGithubAccountSetupController.definition = {
    methods: ["post"],
    url: '/setup/github/account/{integration}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ChooseGithubAccountSetupController::__invoke
* @route '/setup/github/account/{integration}'
*/
ChooseGithubAccountSetupController.url = (args: { integration: string | { id: string } } | [integration: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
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

    return ChooseGithubAccountSetupController.definition.url
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ChooseGithubAccountSetupController::__invoke
* @route '/setup/github/account/{integration}'
*/
ChooseGithubAccountSetupController.post = (args: { integration: string | { id: string } } | [integration: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseGithubAccountSetupController.url(args, options),
    method: 'post',
})

export default ChooseGithubAccountSetupController