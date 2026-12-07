import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ReviseRuleProposalPageController::__invoke
* @see app/Http/Controllers/ReviseRuleProposalPageController.php:17
* @route '/processes/proposals/{proposal}/revision'
*/
const ReviseRuleProposalPageController = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReviseRuleProposalPageController.url(args, options),
    method: 'post',
})

ReviseRuleProposalPageController.definition = {
    methods: ["post"],
    url: '/processes/proposals/{proposal}/revision',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ReviseRuleProposalPageController::__invoke
* @see app/Http/Controllers/ReviseRuleProposalPageController.php:17
* @route '/processes/proposals/{proposal}/revision'
*/
ReviseRuleProposalPageController.url = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ReviseRuleProposalPageController.definition.url
            .replace('{proposal}', parsedArgs.proposal.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ReviseRuleProposalPageController::__invoke
* @see app/Http/Controllers/ReviseRuleProposalPageController.php:17
* @route '/processes/proposals/{proposal}/revision'
*/
ReviseRuleProposalPageController.post = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReviseRuleProposalPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ReviseRuleProposalPageController::__invoke
* @see app/Http/Controllers/ReviseRuleProposalPageController.php:17
* @route '/processes/proposals/{proposal}/revision'
*/
const ReviseRuleProposalPageControllerForm = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReviseRuleProposalPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ReviseRuleProposalPageController::__invoke
* @see app/Http/Controllers/ReviseRuleProposalPageController.php:17
* @route '/processes/proposals/{proposal}/revision'
*/
ReviseRuleProposalPageControllerForm.post = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReviseRuleProposalPageController.url(args, options),
    method: 'post',
})

ReviseRuleProposalPageController.form = ReviseRuleProposalPageControllerForm

export default ReviseRuleProposalPageController