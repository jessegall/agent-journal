import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
import service from './service'
/**
* @see \Domain\Machines\Http\Controllers\OfferMachineController::__invoke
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
* @see \Domain\Machines\Http\Controllers\OfferMachineController::__invoke
* @route '/settings/machines/line'
*/
offer.url = (options?: RouteQueryOptions) => {
    return offer.definition.url + queryParams(options)
}

/**
* @see \Domain\Machines\Http\Controllers\OfferMachineController::__invoke
* @route '/settings/machines/line'
*/
offer.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: offer.url(options),
    method: 'post',
})

/**
* @see \Domain\Machines\Http\Controllers\ConnectMachineController::__invoke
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
* @see \Domain\Machines\Http\Controllers\ConnectMachineController::__invoke
* @route '/machines/connect'
*/
connect.url = (options?: RouteQueryOptions) => {
    return connect.definition.url + queryParams(options)
}

/**
* @see \Domain\Machines\Http\Controllers\ConnectMachineController::__invoke
* @route '/machines/connect'
*/
connect.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: connect.url(options),
    method: 'post',
})

/**
* @see \Domain\Machines\Http\Controllers\ShowMachineScriptController::__invoke
* @route '/install/m/{number}'
*/
export const script = (args: { number: string | number } | [number: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: script.url(args, options),
    method: 'get',
})

script.definition = {
    methods: ["get","head"],
    url: '/install/m/{number}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Machines\Http\Controllers\ShowMachineScriptController::__invoke
* @route '/install/m/{number}'
*/
script.url = (args: { number: string | number } | [number: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { number: args }
    }

    if (Array.isArray(args)) {
        args = {
            number: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        number: args.number,
    }

    return script.definition.url
            .replace('{number}', parsedArgs.number.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Machines\Http\Controllers\ShowMachineScriptController::__invoke
* @route '/install/m/{number}'
*/
script.get = (args: { number: string | number } | [number: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: script.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Machines\Http\Controllers\ShowMachineScriptController::__invoke
* @route '/install/m/{number}'
*/
script.head = (args: { number: string | number } | [number: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: script.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Machines\Http\Controllers\ShowMachineProgramController::__invoke
* @route '/install/m/{number}/{system}'
*/
export const program = (args: { number: string | number, system: string | number } | [number: string | number, system: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: program.url(args, options),
    method: 'get',
})

program.definition = {
    methods: ["get","head"],
    url: '/install/m/{number}/{system}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Machines\Http\Controllers\ShowMachineProgramController::__invoke
* @route '/install/m/{number}/{system}'
*/
program.url = (args: { number: string | number, system: string | number } | [number: string | number, system: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            number: args[0],
            system: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        number: args.number,
        system: args.system,
    }

    return program.definition.url
            .replace('{number}', parsedArgs.number.toString())
            .replace('{system}', parsedArgs.system.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Machines\Http\Controllers\ShowMachineProgramController::__invoke
* @route '/install/m/{number}/{system}'
*/
program.get = (args: { number: string | number, system: string | number } | [number: string | number, system: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: program.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Machines\Http\Controllers\ShowMachineProgramController::__invoke
* @route '/install/m/{number}/{system}'
*/
program.head = (args: { number: string | number, system: string | number } | [number: string | number, system: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: program.url(args, options),
    method: 'head',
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
    connect: Object.assign(connect, connect),
    script: Object.assign(script, script),
    program: Object.assign(program, program),
    service: Object.assign(service, service),
    next: Object.assign(next, next),
    snapshots: Object.assign(snapshots, snapshots),
}

export default machines