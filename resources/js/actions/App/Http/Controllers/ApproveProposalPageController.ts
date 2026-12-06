import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ApproveProposalPageController::__invoke
* @see app/Http/Controllers/ApproveProposalPageController.php:19
* @route '/processes/proposals/{proposal}/approval'
*/
const ApproveProposalPageController = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApproveProposalPageController.url(args, options),
    method: 'post',
})

ApproveProposalPageController.definition = {
    methods: ["post"],
    url: '/processes/proposals/{proposal}/approval',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ApproveProposalPageController::__invoke
* @see app/Http/Controllers/ApproveProposalPageController.php:19
* @route '/processes/proposals/{proposal}/approval'
*/
ApproveProposalPageController.url = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ApproveProposalPageController.definition.url
            .replace('{proposal}', parsedArgs.proposal.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ApproveProposalPageController::__invoke
* @see app/Http/Controllers/ApproveProposalPageController.php:19
* @route '/processes/proposals/{proposal}/approval'
*/
ApproveProposalPageController.post = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApproveProposalPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ApproveProposalPageController::__invoke
* @see app/Http/Controllers/ApproveProposalPageController.php:19
* @route '/processes/proposals/{proposal}/approval'
*/
const ApproveProposalPageControllerForm = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ApproveProposalPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ApproveProposalPageController::__invoke
* @see app/Http/Controllers/ApproveProposalPageController.php:19
* @route '/processes/proposals/{proposal}/approval'
*/
ApproveProposalPageControllerForm.post = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ApproveProposalPageController.url(args, options),
    method: 'post',
})

ApproveProposalPageController.form = ApproveProposalPageControllerForm

export default ApproveProposalPageController