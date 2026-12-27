import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ConnectMachineController::__invoke
* @route '/machines/connect'
*/
const ConnectMachineController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConnectMachineController.url(options),
    method: 'post',
})

ConnectMachineController.definition = {
    methods: ["post"],
    url: '/machines/connect',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\ConnectMachineController::__invoke
* @route '/machines/connect'
*/
ConnectMachineController.url = (options?: RouteQueryOptions) => {
    return ConnectMachineController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ConnectMachineController::__invoke
* @route '/machines/connect'
*/
ConnectMachineController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConnectMachineController.url(options),
    method: 'post',
})

export default ConnectMachineController