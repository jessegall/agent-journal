import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\FinishRemoteSignInController::__invoke
* @route '/integrations/remote-sign-in/return'
*/
const FinishRemoteSignInController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: FinishRemoteSignInController.url(options),
    method: 'get',
})

FinishRemoteSignInController.definition = {
    methods: ["get","head"],
    url: '/integrations/remote-sign-in/return',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\FinishRemoteSignInController::__invoke
* @route '/integrations/remote-sign-in/return'
*/
FinishRemoteSignInController.url = (options?: RouteQueryOptions) => {
    return FinishRemoteSignInController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\FinishRemoteSignInController::__invoke
* @route '/integrations/remote-sign-in/return'
*/
FinishRemoteSignInController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: FinishRemoteSignInController.url(options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\FinishRemoteSignInController::__invoke
* @route '/integrations/remote-sign-in/return'
*/
FinishRemoteSignInController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: FinishRemoteSignInController.url(options),
    method: 'head',
})

export default FinishRemoteSignInController