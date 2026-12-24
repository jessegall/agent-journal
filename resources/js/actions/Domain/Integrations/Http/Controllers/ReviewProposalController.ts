import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ReviewProposalController::__invoke
* @route '/integrations/proposals/{proposal}/review'
*/
const ReviewProposalController = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReviewProposalController.url(args, options),
    method: 'post',
})

ReviewProposalController.definition = {
    methods: ["post"],
    url: '/integrations/proposals/{proposal}/review',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ReviewProposalController::__invoke
* @route '/integrations/proposals/{proposal}/review'
*/
ReviewProposalController.url = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { proposal: args }
    }

    if (Array.isArray(args)) {
        args = {
            proposal: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        proposal: args.proposal,
    }

    return ReviewProposalController.definition.url
            .replace('{proposal}', parsedArgs.proposal.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ReviewProposalController::__invoke
* @route '/integrations/proposals/{proposal}/review'
*/
ReviewProposalController.post = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReviewProposalController.url(args, options),
    method: 'post',
})

export default ReviewProposalController