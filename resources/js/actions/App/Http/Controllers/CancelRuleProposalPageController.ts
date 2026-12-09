import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\CancelRuleProposalPageController::__invoke
* @see app/Http/Controllers/CancelRuleProposalPageController.php:16
* @route '/processes/proposals/{proposal}/cancellation'
*/
const CancelRuleProposalPageController = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelRuleProposalPageController.url(args, options),
    method: 'post',
})

CancelRuleProposalPageController.definition = {
    methods: ["post"],
    url: '/processes/proposals/{proposal}/cancellation',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CancelRuleProposalPageController::__invoke
* @see app/Http/Controllers/CancelRuleProposalPageController.php:16
* @route '/processes/proposals/{proposal}/cancellation'
*/
CancelRuleProposalPageController.url = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return CancelRuleProposalPageController.definition.url
            .replace('{proposal}', parsedArgs.proposal.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\CancelRuleProposalPageController::__invoke
* @see app/Http/Controllers/CancelRuleProposalPageController.php:16
* @route '/processes/proposals/{proposal}/cancellation'
*/
CancelRuleProposalPageController.post = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelRuleProposalPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CancelRuleProposalPageController::__invoke
* @see app/Http/Controllers/CancelRuleProposalPageController.php:16
* @route '/processes/proposals/{proposal}/cancellation'
*/
const CancelRuleProposalPageControllerForm = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelRuleProposalPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CancelRuleProposalPageController::__invoke
* @see app/Http/Controllers/CancelRuleProposalPageController.php:16
* @route '/processes/proposals/{proposal}/cancellation'
*/
CancelRuleProposalPageControllerForm.post = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelRuleProposalPageController.url(args, options),
    method: 'post',
})

CancelRuleProposalPageController.form = CancelRuleProposalPageControllerForm

export default CancelRuleProposalPageController