import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ShowAgentGitCredentialsController::__invoke
* @route '/integrations/git/credentials'
*/
const ShowAgentGitCredentialsController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowAgentGitCredentialsController.url(options),
    method: 'post',
})

ShowAgentGitCredentialsController.definition = {
    methods: ["post"],
    url: '/integrations/git/credentials',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ShowAgentGitCredentialsController::__invoke
* @route '/integrations/git/credentials'
*/
ShowAgentGitCredentialsController.url = (options?: RouteQueryOptions) => {
    return ShowAgentGitCredentialsController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ShowAgentGitCredentialsController::__invoke
* @route '/integrations/git/credentials'
*/
ShowAgentGitCredentialsController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowAgentGitCredentialsController.url(options),
    method: 'post',
})

export default ShowAgentGitCredentialsController