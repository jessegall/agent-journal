import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\TakeTunnelSignInController::__invoke
* @route '/journal-tunnels/line'
*/
const TakeTunnelSignInController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeTunnelSignInController.url(options),
    method: 'post',
})

TakeTunnelSignInController.definition = {
    methods: ["post"],
    url: '/journal-tunnels/line',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\TakeTunnelSignInController::__invoke
* @route '/journal-tunnels/line'
*/
TakeTunnelSignInController.url = (options?: RouteQueryOptions) => {
    return TakeTunnelSignInController.definition.url + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\TakeTunnelSignInController::__invoke
* @route '/journal-tunnels/line'
*/
TakeTunnelSignInController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeTunnelSignInController.url(options),
    method: 'post',
})

export default TakeTunnelSignInController