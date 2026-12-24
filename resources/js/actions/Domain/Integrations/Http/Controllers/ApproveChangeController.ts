import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ApproveChangeController::__invoke
* @route '/integrations/services/{draft}/approve-change'
*/
const ApproveChangeController = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApproveChangeController.url(args, options),
    method: 'post',
})

ApproveChangeController.definition = {
    methods: ["post"],
    url: '/integrations/services/{draft}/approve-change',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ApproveChangeController::__invoke
* @route '/integrations/services/{draft}/approve-change'
*/
ApproveChangeController.url = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ApproveChangeController.definition.url
            .replace('{draft}', parsedArgs.draft.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ApproveChangeController::__invoke
* @route '/integrations/services/{draft}/approve-change'
*/
ApproveChangeController.post = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApproveChangeController.url(args, options),
    method: 'post',
})

export default ApproveChangeController