import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ShowTransferMenuController::__invoke
* @route '/terminal/menus/v1/transfers/{transfer}'
*/
const ShowTransferMenuController = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowTransferMenuController.url(args, options),
    method: 'get',
})

ShowTransferMenuController.definition = {
    methods: ["get","head"],
    url: '/terminal/menus/v1/transfers/{transfer}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowTransferMenuController::__invoke
* @route '/terminal/menus/v1/transfers/{transfer}'
*/
ShowTransferMenuController.url = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ShowTransferMenuController.definition.url
            .replace('{transfer}', parsedArgs.transfer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowTransferMenuController::__invoke
* @route '/terminal/menus/v1/transfers/{transfer}'
*/
ShowTransferMenuController.get = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowTransferMenuController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTransferMenuController::__invoke
* @route '/terminal/menus/v1/transfers/{transfer}'
*/
ShowTransferMenuController.head = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowTransferMenuController.url(args, options),
    method: 'head',
})

export default ShowTransferMenuController