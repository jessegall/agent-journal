import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
import network from './network'
/**
* @see \Domain\Terminals\Http\Controllers\OfferMachineController::__invoke
* @route '/settings/machines/line'
*/
export const offer = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: offer.url(options),
    method: 'post',
})

offer.definition = {
    methods: ["post"],
    url: '/settings/machines/line',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\OfferMachineController::__invoke
* @route '/settings/machines/line'
*/
offer.url = (options?: RouteQueryOptions) => {
    return offer.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\OfferMachineController::__invoke
* @route '/settings/machines/line'
*/
offer.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: offer.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowMachineLineController::__invoke
* @route '/connect/{code}'
*/
export const line = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: line.url(args, options),
    method: 'get',
})

line.definition = {
    methods: ["get","head"],
    url: '/connect/{code}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowMachineLineController::__invoke
* @route '/connect/{code}'
*/
line.url = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { code: args }
    }

    if (Array.isArray(args)) {
        args = {
            code: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        code: args.code,
    }

    return line.definition.url
            .replace('{code}', parsedArgs.code.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowMachineLineController::__invoke
* @route '/connect/{code}'
*/
line.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: line.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowMachineLineController::__invoke
* @route '/connect/{code}'
*/
line.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: line.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Terminals\Http\Controllers\ConnectMachineController::__invoke
* @route '/machines/connect'
*/
export const connect = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: connect.url(options),
    method: 'post',
})

connect.definition = {
    methods: ["post"],
    url: '/machines/connect',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\ConnectMachineController::__invoke
* @route '/machines/connect'
*/
connect.url = (options?: RouteQueryOptions) => {
    return connect.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ConnectMachineController::__invoke
* @route '/machines/connect'
*/
connect.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: connect.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\ReportMachineController::__invoke
* @route '/machines/next'
*/
export const next = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: next.url(options),
    method: 'post',
})

next.definition = {
    methods: ["post"],
    url: '/machines/next',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\ReportMachineController::__invoke
* @route '/machines/next'
*/
next.url = (options?: RouteQueryOptions) => {
    return next.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ReportMachineController::__invoke
* @route '/machines/next'
*/
next.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: next.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\OpenMachineSnapshotController::__invoke
* @route '/machines/snapshots'
*/
export const snapshots = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: snapshots.url(options),
    method: 'post',
})

snapshots.definition = {
    methods: ["post"],
    url: '/machines/snapshots',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\OpenMachineSnapshotController::__invoke
* @route '/machines/snapshots'
*/
snapshots.url = (options?: RouteQueryOptions) => {
    return snapshots.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\OpenMachineSnapshotController::__invoke
* @route '/machines/snapshots'
*/
snapshots.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: snapshots.url(options),
    method: 'post',
})

const machines = {
    offer: Object.assign(offer, offer),
    line: Object.assign(line, line),
    connect: Object.assign(connect, connect),
    next: Object.assign(next, next),
    network: Object.assign(network, network),
    snapshots: Object.assign(snapshots, snapshots),
}

export default machines