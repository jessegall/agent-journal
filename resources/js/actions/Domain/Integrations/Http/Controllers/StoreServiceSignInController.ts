import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\StoreServiceSignInController::__invoke
* @route '/integrations/services/{draft}/sign-in'
*/
const StoreServiceSignInController = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StoreServiceSignInController.url(args, options),
    method: 'post',
})

StoreServiceSignInController.definition = {
    methods: ["post"],
    url: '/integrations/services/{draft}/sign-in',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\StoreServiceSignInController::__invoke
* @route '/integrations/services/{draft}/sign-in'
*/
StoreServiceSignInController.url = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return StoreServiceSignInController.definition.url
            .replace('{draft}', parsedArgs.draft.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\StoreServiceSignInController::__invoke
* @route '/integrations/services/{draft}/sign-in'
*/
StoreServiceSignInController.post = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StoreServiceSignInController.url(args, options),
    method: 'post',
})

export default StoreServiceSignInController