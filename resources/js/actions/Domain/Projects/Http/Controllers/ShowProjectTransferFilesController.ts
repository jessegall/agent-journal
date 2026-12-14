import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\ShowProjectTransferFilesController::__invoke
* @route '/projects/transfers/{transfer}/files'
*/
const ShowProjectTransferFilesController = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowProjectTransferFilesController.url(args, options),
    method: 'get',
})

ShowProjectTransferFilesController.definition = {
    methods: ["get","head"],
    url: '/projects/transfers/{transfer}/files',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectTransferFilesController::__invoke
* @route '/projects/transfers/{transfer}/files'
*/
ShowProjectTransferFilesController.url = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ShowProjectTransferFilesController.definition.url
            .replace('{transfer}', parsedArgs.transfer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectTransferFilesController::__invoke
* @route '/projects/transfers/{transfer}/files'
*/
ShowProjectTransferFilesController.get = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowProjectTransferFilesController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectTransferFilesController::__invoke
* @route '/projects/transfers/{transfer}/files'
*/
ShowProjectTransferFilesController.head = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowProjectTransferFilesController.url(args, options),
    method: 'head',
})

export default ShowProjectTransferFilesController