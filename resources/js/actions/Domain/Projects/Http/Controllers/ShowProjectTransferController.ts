import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\ShowProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}'
*/
const ShowProjectTransferController = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowProjectTransferController.url(args, options),
    method: 'get',
})

ShowProjectTransferController.definition = {
    methods: ["get","head"],
    url: '/projects/transfers/{transfer}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}'
*/
ShowProjectTransferController.url = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { transfer: args }
    }

    if (Array.isArray(args)) {
        args = {
            transfer: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        transfer: args.transfer,
    }

    return ShowProjectTransferController.definition.url
            .replace('{transfer}', parsedArgs.transfer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}'
*/
ShowProjectTransferController.get = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowProjectTransferController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}'
*/
ShowProjectTransferController.head = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowProjectTransferController.url(args, options),
    method: 'head',
})

export default ShowProjectTransferController