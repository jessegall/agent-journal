import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ConnectGitServerController::__invoke
* @route '/integrations/git-servers'
*/
const ConnectGitServerController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConnectGitServerController.url(options),
    method: 'post',
})

ConnectGitServerController.definition = {
    methods: ["post"],
    url: '/integrations/git-servers',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGitServerController::__invoke
* @route '/integrations/git-servers'
*/
ConnectGitServerController.url = (options?: RouteQueryOptions) => {
    return ConnectGitServerController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGitServerController::__invoke
* @route '/integrations/git-servers'
*/
ConnectGitServerController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConnectGitServerController.url(options),
    method: 'post',
})

export default ConnectGitServerController