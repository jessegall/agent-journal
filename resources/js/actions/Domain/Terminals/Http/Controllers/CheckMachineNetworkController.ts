import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\CheckMachineNetworkController::__invoke
* @route '/machines/network/check'
*/
const CheckMachineNetworkController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CheckMachineNetworkController.url(options),
    method: 'get',
})

CheckMachineNetworkController.definition = {
    methods: ["get","head"],
    url: '/machines/network/check',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\CheckMachineNetworkController::__invoke
* @route '/machines/network/check'
*/
CheckMachineNetworkController.url = (options?: RouteQueryOptions) => {
    return CheckMachineNetworkController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\CheckMachineNetworkController::__invoke
* @route '/machines/network/check'
*/
CheckMachineNetworkController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CheckMachineNetworkController.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\CheckMachineNetworkController::__invoke
* @route '/machines/network/check'
*/
CheckMachineNetworkController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: CheckMachineNetworkController.url(options),
    method: 'head',
})

export default CheckMachineNetworkController