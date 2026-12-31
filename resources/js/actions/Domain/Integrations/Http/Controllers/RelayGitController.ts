import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::discover
* @route '/git/github/{owner}/{repository}/{operation}'
*/
const discovere4d7978d550103b1eaa8dbc97200930c = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: discovere4d7978d550103b1eaa8dbc97200930c.url(args, options),
    method: 'get',
})

discovere4d7978d550103b1eaa8dbc97200930c.definition = {
    methods: ["get","head"],
    url: '/git/github/{owner}/{repository}/{operation}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::discover
* @route '/git/github/{owner}/{repository}/{operation}'
*/
discovere4d7978d550103b1eaa8dbc97200930c.url = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            owner: args[0],
            repository: args[1],
            operation: args[2],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        owner: args.owner,
        repository: args.repository,
        operation: args.operation,
    }

    return discovere4d7978d550103b1eaa8dbc97200930c.definition.url
            .replace('{owner}', parsedArgs.owner.toString())
            .replace('{repository}', parsedArgs.repository.toString())
            .replace('{operation}', parsedArgs.operation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::discover
* @route '/git/github/{owner}/{repository}/{operation}'
*/
discovere4d7978d550103b1eaa8dbc97200930c.get = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: discovere4d7978d550103b1eaa8dbc97200930c.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::discover
* @route '/git/github/{owner}/{repository}/{operation}'
*/
discovere4d7978d550103b1eaa8dbc97200930c.head = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: discovere4d7978d550103b1eaa8dbc97200930c.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::discover
* @route '/git/server/{host}/{path}/{operation}'
*/
const discover500c5503184757cc86d0970269c841e3 = (args: { host: string | number, path: string | number, operation: string | number } | [host: string | number, path: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: discover500c5503184757cc86d0970269c841e3.url(args, options),
    method: 'get',
})

discover500c5503184757cc86d0970269c841e3.definition = {
    methods: ["get","head"],
    url: '/git/server/{host}/{path}/{operation}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::discover
* @route '/git/server/{host}/{path}/{operation}'
*/
discover500c5503184757cc86d0970269c841e3.url = (args: { host: string | number, path: string | number, operation: string | number } | [host: string | number, path: string | number, operation: string | number ], options?: RouteQueryOptions) => {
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

    return discover500c5503184757cc86d0970269c841e3.definition.url
            .replace('{host}', parsedArgs.host.toString())
            .replace('{path}', parsedArgs.path.toString())
            .replace('{operation}', parsedArgs.operation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::discover
* @route '/git/server/{host}/{path}/{operation}'
*/
discover500c5503184757cc86d0970269c841e3.get = (args: { host: string | number, path: string | number, operation: string | number } | [host: string | number, path: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: discover500c5503184757cc86d0970269c841e3.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::discover
* @route '/git/server/{host}/{path}/{operation}'
*/
discover500c5503184757cc86d0970269c841e3.head = (args: { host: string | number, path: string | number, operation: string | number } | [host: string | number, path: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: discover500c5503184757cc86d0970269c841e3.url(args, options),
    method: 'head',
})

/**
* Multiple routes resolve to \Domain\Integrations\Http\Controllers\RelayGitController::discover, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `discover['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
export const discover = {
    '/git/github/{owner}/{repository}/{operation}': discovere4d7978d550103b1eaa8dbc97200930c,
    '/git/server/{host}/{path}/{operation}': discover500c5503184757cc86d0970269c841e3,
}

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::transfer
* @route '/git/github/{owner}/{repository}/{operation}'
*/
const transfere4d7978d550103b1eaa8dbc97200930c = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: transfere4d7978d550103b1eaa8dbc97200930c.url(args, options),
    method: 'post',
})

transfere4d7978d550103b1eaa8dbc97200930c.definition = {
    methods: ["post"],
    url: '/git/github/{owner}/{repository}/{operation}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::transfer
* @route '/git/github/{owner}/{repository}/{operation}'
*/
transfere4d7978d550103b1eaa8dbc97200930c.url = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            owner: args[0],
            repository: args[1],
            operation: args[2],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        owner: args.owner,
        repository: args.repository,
        operation: args.operation,
    }

    return transfere4d7978d550103b1eaa8dbc97200930c.definition.url
            .replace('{owner}', parsedArgs.owner.toString())
            .replace('{repository}', parsedArgs.repository.toString())
            .replace('{operation}', parsedArgs.operation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::transfer
* @route '/git/github/{owner}/{repository}/{operation}'
*/
transfere4d7978d550103b1eaa8dbc97200930c.post = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: transfere4d7978d550103b1eaa8dbc97200930c.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::transfer
* @route '/git/server/{host}/{path}/{operation}'
*/
const transfer500c5503184757cc86d0970269c841e3 = (args: { host: string | number, path: string | number, operation: string | number } | [host: string | number, path: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: transfer500c5503184757cc86d0970269c841e3.url(args, options),
    method: 'post',
})

transfer500c5503184757cc86d0970269c841e3.definition = {
    methods: ["post"],
    url: '/git/server/{host}/{path}/{operation}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::transfer
* @route '/git/server/{host}/{path}/{operation}'
*/
transfer500c5503184757cc86d0970269c841e3.url = (args: { host: string | number, path: string | number, operation: string | number } | [host: string | number, path: string | number, operation: string | number ], options?: RouteQueryOptions) => {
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

    return transfer500c5503184757cc86d0970269c841e3.definition.url
            .replace('{host}', parsedArgs.host.toString())
            .replace('{path}', parsedArgs.path.toString())
            .replace('{operation}', parsedArgs.operation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::transfer
* @route '/git/server/{host}/{path}/{operation}'
*/
transfer500c5503184757cc86d0970269c841e3.post = (args: { host: string | number, path: string | number, operation: string | number } | [host: string | number, path: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: transfer500c5503184757cc86d0970269c841e3.url(args, options),
    method: 'post',
})

/**
* Multiple routes resolve to \Domain\Integrations\Http\Controllers\RelayGitController::transfer, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `transfer['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
export const transfer = {
    '/git/github/{owner}/{repository}/{operation}': transfere4d7978d550103b1eaa8dbc97200930c,
    '/git/server/{host}/{path}/{operation}': transfer500c5503184757cc86d0970269c841e3,
}

const RelayGitController = { discover, transfer }

export default RelayGitController