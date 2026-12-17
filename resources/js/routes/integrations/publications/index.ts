import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ShowPushCredentialsController::__invoke
* @route '/integrations/publications/credentials'
*/
export const credentials = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: credentials.url(options),
    method: 'post',
})

credentials.definition = {
    methods: ["post"],
    url: '/integrations/publications/credentials',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ShowPushCredentialsController::__invoke
* @route '/integrations/publications/credentials'
*/
credentials.url = (options?: RouteQueryOptions) => {
    return credentials.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ShowPushCredentialsController::__invoke
* @route '/integrations/publications/credentials'
*/
credentials.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: credentials.url(options),
    method: 'post',
})

const publications = {
    credentials: Object.assign(credentials, credentials),
}

export default publications