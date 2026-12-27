import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\CheckMachineTunnelController::__invoke
* @route '/machine-tunnel/check'
*/
const CheckMachineTunnelController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CheckMachineTunnelController.url(options),
    method: 'get',
})

CheckMachineTunnelController.definition = {
    methods: ["get","head"],
    url: '/machine-tunnel/check',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\CheckMachineTunnelController::__invoke
* @route '/machine-tunnel/check'
*/
CheckMachineTunnelController.url = (options?: RouteQueryOptions) => {
    return CheckMachineTunnelController.definition.url + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\CheckMachineTunnelController::__invoke
* @route '/machine-tunnel/check'
*/
CheckMachineTunnelController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: CheckMachineTunnelController.url(options),
    method: 'get',
})

/**
* @see \Domain\JournalLinks\Http\Controllers\CheckMachineTunnelController::__invoke
* @route '/machine-tunnel/check'
*/
CheckMachineTunnelController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: CheckMachineTunnelController.url(options),
    method: 'head',
})

export default CheckMachineTunnelController