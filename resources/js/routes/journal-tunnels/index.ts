import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
import line5cb817 from './line'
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

/**
* @see \Domain\JournalLinks\Http\Controllers\ShowTunnelLineController::__invoke
* @route '/journal-tunnels/line/{code}'
*/
export const line = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: line.url(args, options),
    method: 'get',
})

line.definition = {
    methods: ["get","head"],
    url: '/journal-tunnels/line/{code}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\ShowTunnelLineController::__invoke
* @route '/journal-tunnels/line/{code}'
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
* @see \Domain\JournalLinks\Http\Controllers\ShowTunnelLineController::__invoke
* @route '/journal-tunnels/line/{code}'
*/
line.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: line.url(args, options),
    method: 'get',
})

/**
* @see \Domain\JournalLinks\Http\Controllers\ShowTunnelLineController::__invoke
* @route '/journal-tunnels/line/{code}'
*/
line.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: line.url(args, options),
    method: 'head',
})

const journalTunnels = {
    signIn: Object.assign(signIn, signIn),
    line: Object.assign(line, line5cb817),
}

export default journalTunnels