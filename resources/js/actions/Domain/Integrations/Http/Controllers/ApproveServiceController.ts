import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ApproveServiceController::__invoke
* @route '/integrations/services/{draft}/approve'
*/
const ApproveServiceController = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApproveServiceController.url(args, options),
    method: 'post',
})

ApproveServiceController.definition = {
    methods: ["post"],
    url: '/integrations/services/{draft}/approve',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ApproveServiceController::__invoke
* @route '/integrations/services/{draft}/approve'
*/
ApproveServiceController.url = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ApproveServiceController.definition.url
            .replace('{draft}', parsedArgs.draft.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ApproveServiceController::__invoke
* @route '/integrations/services/{draft}/approve'
*/
ApproveServiceController.post = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApproveServiceController.url(args, options),
    method: 'post',
})

export default ApproveServiceController