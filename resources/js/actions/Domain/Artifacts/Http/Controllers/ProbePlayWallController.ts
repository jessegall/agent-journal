import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\ProbePlayWallController::__invoke
* @route '/play/probe/{probe}'
*/
const ProbePlayWallController = (args: { probe: string | number } | [probe: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ProbePlayWallController.url(args, options),
    method: 'get',
})

ProbePlayWallController.definition = {
    methods: ["get","head"],
    url: '/play/probe/{probe}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Artifacts\Http\Controllers\ProbePlayWallController::__invoke
* @route '/play/probe/{probe}'
*/
ProbePlayWallController.url = (args: { probe: string | number } | [probe: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { probe: args }
    }

    if (Array.isArray(args)) {
        args = {
            probe: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        probe: args.probe,
    }

    return ProbePlayWallController.definition.url
            .replace('{probe}', parsedArgs.probe.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\ProbePlayWallController::__invoke
* @route '/play/probe/{probe}'
*/
ProbePlayWallController.get = (args: { probe: string | number } | [probe: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ProbePlayWallController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Artifacts\Http\Controllers\ProbePlayWallController::__invoke
* @route '/play/probe/{probe}'
*/
ProbePlayWallController.head = (args: { probe: string | number } | [probe: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ProbePlayWallController.url(args, options),
    method: 'head',
})

export default ProbePlayWallController