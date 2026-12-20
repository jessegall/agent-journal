import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\FinishRemoteSignInController::__invoke
* @route '/integrations/remote-sign-in/return'
*/
export const returnMethod = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: returnMethod.url(options),
    method: 'get',
})

returnMethod.definition = {
    methods: ["get","head"],
    url: '/integrations/remote-sign-in/return',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\FinishRemoteSignInController::__invoke
* @route '/integrations/remote-sign-in/return'
*/
returnMethod.url = (options?: RouteQueryOptions) => {
    return returnMethod.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\FinishRemoteSignInController::__invoke
* @route '/integrations/remote-sign-in/return'
*/
returnMethod.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: returnMethod.url(options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\FinishRemoteSignInController::__invoke
* @route '/integrations/remote-sign-in/return'
*/
returnMethod.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: returnMethod.url(options),
    method: 'head',
})

const remoteSignIn = {
    return: Object.assign(returnMethod, returnMethod),
}

export default remoteSignIn