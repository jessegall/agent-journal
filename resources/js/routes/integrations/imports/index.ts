import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ShowCloneCredentialsController::__invoke
* @route '/integrations/imports/credentials'
*/
export const credentials = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: credentials.url(options),
    method: 'post',
})

credentials.definition = {
    methods: ["post"],
    url: '/integrations/imports/credentials',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ShowCloneCredentialsController::__invoke
* @route '/integrations/imports/credentials'
*/
credentials.url = (options?: RouteQueryOptions) => {
    return credentials.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ShowCloneCredentialsController::__invoke
* @route '/integrations/imports/credentials'
*/
credentials.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: credentials.url(options),
    method: 'post',
})

const imports = {
    credentials: Object.assign(credentials, credentials),
}

export default imports