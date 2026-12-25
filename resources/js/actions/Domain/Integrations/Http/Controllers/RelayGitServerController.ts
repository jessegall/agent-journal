import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\RelayGitServerController::discover
* @route '/git/server/{host}/{path}/{operation}'
*/
export const discover = (args: { host: string | number, path: string | number, operation: string | number } | [host: string | number, path: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: discover.url(args, options),
    method: 'get',
})

discover.definition = {
    methods: ["get","head"],
    url: '/git/server/{host}/{path}/{operation}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitServerController::discover
* @route '/git/server/{host}/{path}/{operation}'
*/
discover.url = (args: { host: string | number, path: string | number, operation: string | number } | [host: string | number, path: string | number, operation: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            host: args[0],
            path: args[1],
            operation: args[2],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        host: args.host,
        path: args.path,
        operation: args.operation,
    }

    return discover.definition.url
            .replace('{host}', parsedArgs.host.toString())
            .replace('{path}', parsedArgs.path.toString())
            .replace('{operation}', parsedArgs.operation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitServerController::discover
* @route '/git/server/{host}/{path}/{operation}'
*/
discover.get = (args: { host: string | number, path: string | number, operation: string | number } | [host: string | number, path: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: discover.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitServerController::discover
* @route '/git/server/{host}/{path}/{operation}'
*/
discover.head = (args: { host: string | number, path: string | number, operation: string | number } | [host: string | number, path: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: discover.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitServerController::transfer
* @route '/git/server/{host}/{path}/{operation}'
*/
export const transfer = (args: { host: string | number, path: string | number, operation: string | number } | [host: string | number, path: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: transfer.url(args, options),
    method: 'post',
})

transfer.definition = {
    methods: ["post"],
    url: '/git/server/{host}/{path}/{operation}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitServerController::transfer
* @route '/git/server/{host}/{path}/{operation}'
*/
transfer.url = (args: { host: string | number, path: string | number, operation: string | number } | [host: string | number, path: string | number, operation: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            host: args[0],
            path: args[1],
            operation: args[2],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        host: args.host,
        path: args.path,
        operation: args.operation,
    }

    return transfer.definition.url
            .replace('{host}', parsedArgs.host.toString())
            .replace('{path}', parsedArgs.path.toString())
            .replace('{operation}', parsedArgs.operation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitServerController::transfer
* @route '/git/server/{host}/{path}/{operation}'
*/
transfer.post = (args: { host: string | number, path: string | number, operation: string | number } | [host: string | number, path: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: transfer.url(args, options),
    method: 'post',
})

const RelayGitServerController = { discover, transfer }

export default RelayGitServerController