import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\CheckMachineTunnelController::__invoke
* @route '/machine-tunnel/check'
*/
export const check = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: check.url(options),
    method: 'get',
})

check.definition = {
    methods: ["get","head"],
    url: '/machine-tunnel/check',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\CheckMachineTunnelController::__invoke
* @route '/machine-tunnel/check'
*/
check.url = (options?: RouteQueryOptions) => {
    return check.definition.url + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\CheckMachineTunnelController::__invoke
* @route '/machine-tunnel/check'
*/
check.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: check.url(options),
    method: 'get',
})

/**
* @see \Domain\JournalLinks\Http\Controllers\CheckMachineTunnelController::__invoke
* @route '/machine-tunnel/check'
*/
check.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: check.url(options),
    method: 'head',
})

const machineTunnel = {
    check: Object.assign(check, check),
}

export default machineTunnel