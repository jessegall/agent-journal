import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\SignInToTunnelController::__invoke
* @route '/journal-tunnels/{provider}/sign-in'
*/
const SignInToTunnelController = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SignInToTunnelController.url(args, options),
    method: 'post',
})

SignInToTunnelController.definition = {
    methods: ["post"],
    url: '/journal-tunnels/{provider}/sign-in',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\SignInToTunnelController::__invoke
* @route '/journal-tunnels/{provider}/sign-in'
*/
SignInToTunnelController.url = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return SignInToTunnelController.definition.url
            .replace('{provider}', parsedArgs.provider.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\SignInToTunnelController::__invoke
* @route '/journal-tunnels/{provider}/sign-in'
*/
SignInToTunnelController.post = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SignInToTunnelController.url(args, options),
    method: 'post',
})

export default SignInToTunnelController