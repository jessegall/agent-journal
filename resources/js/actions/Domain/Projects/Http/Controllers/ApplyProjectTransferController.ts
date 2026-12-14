import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\ApplyProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}/files'
*/
const ApplyProjectTransferController = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApplyProjectTransferController.url(args, options),
    method: 'post',
})

ApplyProjectTransferController.definition = {
    methods: ["post"],
    url: '/projects/transfers/{transfer}/files',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\ApplyProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}/files'
*/
ApplyProjectTransferController.url = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ApplyProjectTransferController.definition.url
            .replace('{transfer}', parsedArgs.transfer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\ApplyProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}/files'
*/
ApplyProjectTransferController.post = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApplyProjectTransferController.url(args, options),
    method: 'post',
})

export default ApplyProjectTransferController