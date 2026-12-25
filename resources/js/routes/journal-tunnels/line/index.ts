import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\TakeTunnelSignInController::__invoke
* @route '/journal-tunnels/line'
*/
export const signIn = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: signIn.url(options),
    method: 'post',
})

signIn.definition = {
    methods: ["post"],
    url: '/journal-tunnels/line',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\TakeTunnelSignInController::__invoke
* @route '/journal-tunnels/line'
*/
signIn.url = (options?: RouteQueryOptions) => {
    return signIn.definition.url + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\TakeTunnelSignInController::__invoke
* @route '/journal-tunnels/line'
*/
signIn.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: signIn.url(options),
    method: 'post',
})

const line = {
    signIn: Object.assign(signIn, signIn),
}

export default line