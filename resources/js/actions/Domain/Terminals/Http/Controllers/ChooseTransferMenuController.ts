import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ChooseTransferMenuController::__invoke
* @route '/terminal/menus/v1/transfers/{transfer}'
*/
const ChooseTransferMenuController = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseTransferMenuController.url(args, options),
    method: 'post',
})

ChooseTransferMenuController.definition = {
    methods: ["post"],
    url: '/terminal/menus/v1/transfers/{transfer}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\ChooseTransferMenuController::__invoke
* @route '/terminal/menus/v1/transfers/{transfer}'
*/
ChooseTransferMenuController.url = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ChooseTransferMenuController.definition.url
            .replace('{transfer}', parsedArgs.transfer.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ChooseTransferMenuController::__invoke
* @route '/terminal/menus/v1/transfers/{transfer}'
*/
ChooseTransferMenuController.post = (args: { transfer: string | number } | [transfer: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseTransferMenuController.url(args, options),
    method: 'post',
})

export default ChooseTransferMenuController