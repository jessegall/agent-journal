import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::__invoke
* @route '/git/github/{owner}/{repository}/{operation}'
*/
const RelayGitController = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RelayGitController.url(args, options),
    method: 'get',
})

RelayGitController.definition = {
    methods: ["get","post","head"],
    url: '/git/github/{owner}/{repository}/{operation}',
} satisfies RouteDefinition<["get","post","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::__invoke
* @route '/git/github/{owner}/{repository}/{operation}'
*/
RelayGitController.url = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions) => {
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

    return RelayGitController.definition.url
            .replace('{owner}', parsedArgs.owner.toString())
            .replace('{repository}', parsedArgs.repository.toString())
            .replace('{operation}', parsedArgs.operation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::__invoke
* @route '/git/github/{owner}/{repository}/{operation}'
*/
RelayGitController.get = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RelayGitController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::__invoke
* @route '/git/github/{owner}/{repository}/{operation}'
*/
RelayGitController.post = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RelayGitController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\RelayGitController::__invoke
* @route '/git/github/{owner}/{repository}/{operation}'
*/
RelayGitController.head = (args: { owner: string | number, repository: string | number, operation: string | number } | [owner: string | number, repository: string | number, operation: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RelayGitController.url(args, options),
    method: 'head',
})

export default RelayGitController