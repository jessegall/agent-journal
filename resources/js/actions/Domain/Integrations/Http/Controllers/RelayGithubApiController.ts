import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults, validateParameters } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
const RelayGithubApiController = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RelayGithubApiController.url(args, options),
    method: 'get',
})

RelayGithubApiController.definition = {
    methods: ["get","head","post","put","patch","delete","options","query"],
    url: '/git/github/{host}/{path?}',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options","query"]>

/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
RelayGithubApiController.url = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions) => {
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

    return RelayGithubApiController.definition.url
            .replace('{host}', parsedArgs.host.toString())
            .replace('{path?}', parsedArgs.path?.toString() ?? '')
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
RelayGithubApiController.get = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RelayGithubApiController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
RelayGithubApiController.head = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RelayGithubApiController.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
RelayGithubApiController.post = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RelayGithubApiController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
RelayGithubApiController.put = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: RelayGithubApiController.url(args, options),
    method: 'put',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
RelayGithubApiController.patch = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: RelayGithubApiController.url(args, options),
    method: 'patch',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
RelayGithubApiController.delete = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RelayGithubApiController.url(args, options),
    method: 'delete',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
RelayGithubApiController.options = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: RelayGithubApiController.url(args, options),
    method: 'options',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGithubApiController::__invoke
* @route '/git/github/{host}/{path?}'
*/
RelayGithubApiController.query = (args: { host: string | number, path?: string | number } | [host: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'query'> => ({
    url: RelayGithubApiController.url(args, options),
    method: 'query',
})

export default RelayGithubApiController