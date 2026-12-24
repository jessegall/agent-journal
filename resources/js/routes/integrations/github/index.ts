import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults, validateParameters } from './../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
export const relay = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: relay.url(args, options),
    method: 'get',
})

relay.definition = {
    methods: ["get","head","post","put","patch","delete","options","query"],
    url: '/git/github/{host}/{path?}',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options","query"]>

/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
relay.url = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            host: args[0],
            path: args[1],
        }
    }

    args = applyUrlDefaults(args)

    validateParameters(args, [
        "path",
    ])

    const parsedArgs = {
        host: args.host,
        path: args.path,
    }

    return relay.definition.url
            .replace('{host}', parsedArgs.host.toString())
            .replace('{path?}', parsedArgs.path?.toString() ?? '')
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
relay.get = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: relay.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
relay.head = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: relay.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
relay.post = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: relay.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
relay.put = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: relay.url(args, options),
    method: 'put',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
relay.patch = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: relay.url(args, options),
    method: 'patch',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
relay.delete = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: relay.url(args, options),
    method: 'delete',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
relay.options = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: relay.url(args, options),
    method: 'options',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
relay.query = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'query'> => ({
    url: relay.url(args, options),
    method: 'query',
})

const github = {
    relay: Object.assign(relay, relay),
}

export default github