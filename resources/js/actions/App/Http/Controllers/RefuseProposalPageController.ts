import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\RefuseProposalPageController::__invoke
* @see app/Http/Controllers/RefuseProposalPageController.php:19
* @route '/processes/proposals/{proposal}/rejection'
*/
const RefuseProposalPageController = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RefuseProposalPageController.url(args, options),
    method: 'post',
})

RefuseProposalPageController.definition = {
    methods: ["post"],
    url: '/processes/proposals/{proposal}/rejection',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\RefuseProposalPageController::__invoke
* @see app/Http/Controllers/RefuseProposalPageController.php:19
* @route '/processes/proposals/{proposal}/rejection'
*/
RefuseProposalPageController.url = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RefuseProposalPageController.definition.url
            .replace('{proposal}', parsedArgs.proposal.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RefuseProposalPageController::__invoke
* @see app/Http/Controllers/RefuseProposalPageController.php:19
* @route '/processes/proposals/{proposal}/rejection'
*/
RefuseProposalPageController.post = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RefuseProposalPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RefuseProposalPageController::__invoke
* @see app/Http/Controllers/RefuseProposalPageController.php:19
* @route '/processes/proposals/{proposal}/rejection'
*/
const RefuseProposalPageControllerForm = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RefuseProposalPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RefuseProposalPageController::__invoke
* @see app/Http/Controllers/RefuseProposalPageController.php:19
* @route '/processes/proposals/{proposal}/rejection'
*/
RefuseProposalPageControllerForm.post = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RefuseProposalPageController.url(args, options),
    method: 'post',
})

RefuseProposalPageController.form = RefuseProposalPageControllerForm

export default RefuseProposalPageController