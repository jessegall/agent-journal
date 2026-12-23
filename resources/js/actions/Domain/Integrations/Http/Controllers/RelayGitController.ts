import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::discover
* @route '/git/github/{owner}/{repository}/{operation}'
*/
export const discover = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: discover.url(args, options),
    method: 'get',
})

discover.definition = {
    methods: ["get","head"],
    url: '/git/github/{owner}/{repository}/{operation}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::discover
* @route '/git/github/{owner}/{repository}/{operation}'
*/
discover.url = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions) => {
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

    return discover.definition.url
            .replace('{owner}', parsedArgs.owner.toString())
            .replace('{repository}', parsedArgs.repository.toString())
            .replace('{operation}', parsedArgs.operation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::discover
* @route '/git/github/{owner}/{repository}/{operation}'
*/
discover.get = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: discover.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::discover
* @route '/git/github/{owner}/{repository}/{operation}'
*/
discover.head = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: discover.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::transfer
* @route '/git/github/{owner}/{repository}/{operation}'
*/
export const transfer = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: transfer.url(args, options),
    method: 'post',
})

transfer.definition = {
    methods: ["post"],
    url: '/git/github/{owner}/{repository}/{operation}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::transfer
* @route '/git/github/{owner}/{repository}/{operation}'
*/
transfer.url = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions) => {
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

    return transfer.definition.url
            .replace('{owner}', parsedArgs.owner.toString())
            .replace('{repository}', parsedArgs.repository.toString())
            .replace('{operation}', parsedArgs.operation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::transfer
* @route '/git/github/{owner}/{repository}/{operation}'
*/
transfer.post = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: transfer.url(args, options),
    method: 'post',
})

const RelayGitController = { discover, transfer }

export default RelayGitController