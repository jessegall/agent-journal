import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ShowAgentGitCredentialsController::__invoke
* @route '/integrations/git/credentials'
*/
export const credentials = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: credentials.url(options),
    method: 'post',
})

credentials.definition = {
    methods: ["post"],
    url: '/integrations/git/credentials',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ShowAgentGitCredentialsController::__invoke
* @route '/integrations/git/credentials'
*/
credentials.url = (options?: RouteQueryOptions) => {
    return credentials.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ShowAgentGitCredentialsController::__invoke
* @route '/integrations/git/credentials'
*/
credentials.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: credentials.url(options),
    method: 'post',
})

const git = {
    credentials: Object.assign(credentials, credentials),
}

export default git