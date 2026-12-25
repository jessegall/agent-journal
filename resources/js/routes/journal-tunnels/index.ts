import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\SignInToTunnelController::__invoke
* @route '/journal-tunnels/{provider}/sign-in'
*/
export const signIn = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: signIn.url(args, options),
    method: 'post',
})

signIn.definition = {
    methods: ["post"],
    url: '/journal-tunnels/{provider}/sign-in',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\SignInToTunnelController::__invoke
* @route '/journal-tunnels/{provider}/sign-in'
*/
signIn.url = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return signIn.definition.url
            .replace('{provider}', parsedArgs.provider.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\SignInToTunnelController::__invoke
* @route '/journal-tunnels/{provider}/sign-in'
*/
signIn.post = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: signIn.url(args, options),
    method: 'post',
})

const journalTunnels = {
    signIn: Object.assign(signIn, signIn),
}

export default journalTunnels