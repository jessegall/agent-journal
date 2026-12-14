import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
import chats from './chats'
import menus from './menus'
/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController::__invoke
* @route '/terminal/bundle'
*/
export const bundleDigest = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: bundleDigest.url(options),
    method: 'get',
})

bundleDigest.definition = {
    methods: ["get","head"],
    url: '/terminal/bundle',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController::__invoke
* @route '/terminal/bundle'
*/
bundleDigest.url = (options?: RouteQueryOptions) => {
    return bundleDigest.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController::__invoke
* @route '/terminal/bundle'
*/
bundleDigest.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: bundleDigest.url(options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController::__invoke
* @route '/terminal/bundle'
*/
bundleDigest.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: bundleDigest.url(options),
    method: 'head',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleController::__invoke
* @route '/terminal/bundle/{digest}'
*/
export const bundle = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: bundle.url(args, options),
    method: 'get',
})

bundle.definition = {
    methods: ["get","head"],
    url: '/terminal/bundle/{digest}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleController::__invoke
* @route '/terminal/bundle/{digest}'
*/
bundle.url = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { digest: args }
    }

    if (Array.isArray(args)) {
        args = {
            digest: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        digest: args.digest,
    }

    return bundle.definition.url
            .replace('{digest}', parsedArgs.digest.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleController::__invoke
* @route '/terminal/bundle/{digest}'
*/
bundle.get = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: bundle.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowTerminalBundleController::__invoke
* @route '/terminal/bundle/{digest}'
*/
bundle.head = (args: { digest: string | number } | [digest: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: bundle.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Terminals\Http\Controllers\StartTerminalSessionController::__invoke
* @route '/terminal/sessions'
*/
export const sessions = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sessions.url(options),
    method: 'post',
})

sessions.definition = {
    methods: ["post"],
    url: '/terminal/sessions',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\StartTerminalSessionController::__invoke
* @route '/terminal/sessions'
*/
sessions.url = (options?: RouteQueryOptions) => {
    return sessions.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\StartTerminalSessionController::__invoke
* @route '/terminal/sessions'
*/
sessions.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sessions.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\WakeTerminalProgramController::__invoke
* @route '/hooks/journal/terminal-wake'
*/
export const wake = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: wake.url(options),
    method: 'post',
})

wake.definition = {
    methods: ["post"],
    url: '/hooks/journal/terminal-wake',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\WakeTerminalProgramController::__invoke
* @route '/hooks/journal/terminal-wake'
*/
wake.url = (options?: RouteQueryOptions) => {
    return wake.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\WakeTerminalProgramController::__invoke
* @route '/hooks/journal/terminal-wake'
*/
wake.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: wake.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\SignTerminalChatController::__invoke
* @route '/terminal/sessions/sign'
*/
export const sign = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sign.url(options),
    method: 'post',
})

sign.definition = {
    methods: ["post"],
    url: '/terminal/sessions/sign',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\SignTerminalChatController::__invoke
* @route '/terminal/sessions/sign'
*/
sign.url = (options?: RouteQueryOptions) => {
    return sign.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\SignTerminalChatController::__invoke
* @route '/terminal/sessions/sign'
*/
sign.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: sign.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\EndTerminalChatController::__invoke
* @route '/terminal/sessions/end'
*/
export const end = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: end.url(options),
    method: 'post',
})

end.definition = {
    methods: ["post"],
    url: '/terminal/sessions/end',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\EndTerminalChatController::__invoke
* @route '/terminal/sessions/end'
*/
end.url = (options?: RouteQueryOptions) => {
    return end.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\EndTerminalChatController::__invoke
* @route '/terminal/sessions/end'
*/
end.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: end.url(options),
    method: 'post',
})

const terminals = {
    bundleDigest: Object.assign(bundleDigest, bundleDigest),
    bundle: Object.assign(bundle, bundle),
    sessions: Object.assign(sessions, sessions),
    chats: Object.assign(chats, chats),
    menus: Object.assign(menus, menus),
    wake: Object.assign(wake, wake),
    sign: Object.assign(sign, sign),
    end: Object.assign(end, end),
}

export default terminals