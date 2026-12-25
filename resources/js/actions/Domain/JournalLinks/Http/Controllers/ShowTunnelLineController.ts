import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\ShowTunnelLineController::__invoke
* @route '/journal-tunnels/line/{code}'
*/
const ShowTunnelLineController = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowTunnelLineController.url(args, options),
    method: 'get',
})

ShowTunnelLineController.definition = {
    methods: ["get","head"],
    url: '/journal-tunnels/line/{code}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\ShowTunnelLineController::__invoke
* @route '/journal-tunnels/line/{code}'
*/
ShowTunnelLineController.url = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ShowTunnelLineController.definition.url
            .replace('{code}', parsedArgs.code.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\ShowTunnelLineController::__invoke
* @route '/journal-tunnels/line/{code}'
*/
ShowTunnelLineController.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowTunnelLineController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\JournalLinks\Http\Controllers\ShowTunnelLineController::__invoke
* @route '/journal-tunnels/line/{code}'
*/
ShowTunnelLineController.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowTunnelLineController.url(args, options),
    method: 'head',
})

export default ShowTunnelLineController