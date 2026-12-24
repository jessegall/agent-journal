import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\UpdateTunnelAccessController::__invoke
* @route '/journal-tunnels/{provider}'
*/
const UpdateTunnelAccessController = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateTunnelAccessController.url(args, options),
    method: 'post',
})

UpdateTunnelAccessController.definition = {
    methods: ["post"],
    url: '/journal-tunnels/{provider}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\UpdateTunnelAccessController::__invoke
* @route '/journal-tunnels/{provider}'
*/
UpdateTunnelAccessController.url = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { provider: args }
    }

    if (Array.isArray(args)) {
        args = {
            provider: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        provider: args.provider,
    }

    return UpdateTunnelAccessController.definition.url
            .replace('{provider}', parsedArgs.provider.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\UpdateTunnelAccessController::__invoke
* @route '/journal-tunnels/{provider}'
*/
UpdateTunnelAccessController.post = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateTunnelAccessController.url(args, options),
    method: 'post',
})

export default UpdateTunnelAccessController