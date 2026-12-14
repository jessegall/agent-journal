import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\CompleteProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}/done'
*/
const CompleteProjectTransferController = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CompleteProjectTransferController.url(args, options),
    method: 'post',
})

CompleteProjectTransferController.definition = {
    methods: ["post"],
    url: '/projects/transfers/{transfer}/done',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\CompleteProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}/done'
*/
CompleteProjectTransferController.url = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return CompleteProjectTransferController.definition.url
            .replace('{transfer}', parsedArgs.transfer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\CompleteProjectTransferController::__invoke
* @route '/projects/transfers/{transfer}/done'
*/
CompleteProjectTransferController.post = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CompleteProjectTransferController.url(args, options),
    method: 'post',
})

export default CompleteProjectTransferController