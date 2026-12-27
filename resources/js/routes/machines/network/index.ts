import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\CheckMachineNetworkController::__invoke
* @route '/machines/network/check'
*/
export const check = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: check.url(options),
    method: 'get',
})

check.definition = {
    methods: ["get","head"],
    url: '/machines/network/check',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\CheckMachineNetworkController::__invoke
* @route '/machines/network/check'
*/
check.url = (options?: RouteQueryOptions) => {
    return check.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\CheckMachineNetworkController::__invoke
* @route '/machines/network/check'
*/
check.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: check.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\CheckMachineNetworkController::__invoke
* @route '/machines/network/check'
*/
check.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: check.url(options),
    method: 'head',
})

const network = {
    check: Object.assign(check, check),
}

export default network