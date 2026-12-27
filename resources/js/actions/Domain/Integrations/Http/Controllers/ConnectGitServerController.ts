import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ConnectGitServerController::__invoke
* @route '/integrations/git-servers/{service}'
*/
const ConnectGitServerController = (args: { service: string | number } | [service: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConnectGitServerController.url(args, options),
    method: 'post',
})

ConnectGitServerController.definition = {
    methods: ["post"],
    url: '/integrations/git-servers/{service}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGitServerController::__invoke
* @route '/integrations/git-servers/{service}'
*/
ConnectGitServerController.url = (args: { service: string | number } | [service: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { service: args }
    }

    if (Array.isArray(args)) {
        args = {
            service: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        service: args.service,
    }

    return ConnectGitServerController.definition.url
            .replace('{service}', parsedArgs.service.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGitServerController::__invoke
* @route '/integrations/git-servers/{service}'
*/
ConnectGitServerController.post = (args: { service: string | number } | [service: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConnectGitServerController.url(args, options),
    method: 'post',
})

export default ConnectGitServerController