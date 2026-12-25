import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
import server from './server'
/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::relay
* @route '/git/github/{owner}/{repository}/{operation}'
*/
export const relay = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: relay.url(args, options),
    method: 'get',
})

relay.definition = {
    methods: ["get","head"],
    url: '/git/github/{owner}/{repository}/{operation}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::relay
* @route '/git/github/{owner}/{repository}/{operation}'
*/
relay.url = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions) => {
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

    return relay.definition.url
            .replace('{owner}', parsedArgs.owner.toString())
            .replace('{repository}', parsedArgs.repository.toString())
            .replace('{operation}', parsedArgs.operation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::relay
* @route '/git/github/{owner}/{repository}/{operation}'
*/
relay.get = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: relay.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::relay
* @route '/git/github/{owner}/{repository}/{operation}'
*/
relay.head = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: relay.url(args, options),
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

const git = {
    relay: Object.assign(relay, relay),
    transfer: Object.assign(transfer, transfer),
    server: Object.assign(server, server),
}

export default git