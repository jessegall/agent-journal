import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\StartRemoteSignInController::__invoke
* @route '/integrations/services/{draft}/remote-sign-in'
*/
const StartRemoteSignInController = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartRemoteSignInController.url(args, options),
    method: 'post',
})

StartRemoteSignInController.definition = {
    methods: ["post"],
    url: '/integrations/services/{draft}/remote-sign-in',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\StartRemoteSignInController::__invoke
* @route '/integrations/services/{draft}/remote-sign-in'
*/
StartRemoteSignInController.url = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { draft: args }
    }

    if (Array.isArray(args)) {
        args = {
            draft: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        draft: args.draft,
    }

    return StartRemoteSignInController.definition.url
            .replace('{draft}', parsedArgs.draft.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\StartRemoteSignInController::__invoke
* @route '/integrations/services/{draft}/remote-sign-in'
*/
StartRemoteSignInController.post = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartRemoteSignInController.url(args, options),
    method: 'post',
})

export default StartRemoteSignInController