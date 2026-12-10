import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::shellRequests
* @see app/Http/Controllers/Pages/ShellRequestsController.php:17
* @route '/processes'
*/
export const shellRequests = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: shellRequests.url(options),
    method: 'get',
})

shellRequests.definition = {
    methods: ["get","head"],
    url: '/processes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::shellRequests
* @see app/Http/Controllers/Pages/ShellRequestsController.php:17
* @route '/processes'
*/
shellRequests.url = (options?: RouteQueryOptions) => {
    return shellRequests.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::shellRequests
* @see app/Http/Controllers/Pages/ShellRequestsController.php:17
* @route '/processes'
*/
shellRequests.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: shellRequests.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::shellRequests
* @see app/Http/Controllers/Pages/ShellRequestsController.php:17
* @route '/processes'
*/
shellRequests.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: shellRequests.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::shellRequests
* @see app/Http/Controllers/Pages/ShellRequestsController.php:17
* @route '/processes'
*/
const shellRequestsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: shellRequests.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::shellRequests
* @see app/Http/Controllers/Pages/ShellRequestsController.php:17
* @route '/processes'
*/
shellRequestsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: shellRequests.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::shellRequests
* @see app/Http/Controllers/Pages/ShellRequestsController.php:17
* @route '/processes'
*/
shellRequestsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: shellRequests.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

shellRequests.form = shellRequestsForm

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::shellRequest
* @see app/Http/Controllers/Pages/ShellRequestsController.php:22
* @route '/processes/requests/{request}'
*/
export const shellRequest = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: shellRequest.url(args, options),
    method: 'get',
})

shellRequest.definition = {
    methods: ["get","head"],
    url: '/processes/requests/{request}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::shellRequest
* @see app/Http/Controllers/Pages/ShellRequestsController.php:22
* @route '/processes/requests/{request}'
*/
shellRequest.url = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { request: args }
    }

    if (Array.isArray(args)) {
        args = {
            request: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        request: args.request,
    }

    return shellRequest.definition.url
            .replace('{request}', parsedArgs.request.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::shellRequest
* @see app/Http/Controllers/Pages/ShellRequestsController.php:22
* @route '/processes/requests/{request}'
*/
shellRequest.get = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: shellRequest.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::shellRequest
* @see app/Http/Controllers/Pages/ShellRequestsController.php:22
* @route '/processes/requests/{request}'
*/
shellRequest.head = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: shellRequest.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::shellRequest
* @see app/Http/Controllers/Pages/ShellRequestsController.php:22
* @route '/processes/requests/{request}'
*/
const shellRequestForm = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: shellRequest.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::shellRequest
* @see app/Http/Controllers/Pages/ShellRequestsController.php:22
* @route '/processes/requests/{request}'
*/
shellRequestForm.get = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: shellRequest.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::shellRequest
* @see app/Http/Controllers/Pages/ShellRequestsController.php:22
* @route '/processes/requests/{request}'
*/
shellRequestForm.head = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: shellRequest.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

shellRequest.form = shellRequestForm

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runs
* @see app/Http/Controllers/Pages/ProcessRunsController.php:18
* @route '/processes/runs'
*/
export const runs = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: runs.url(options),
    method: 'get',
})

runs.definition = {
    methods: ["get","head"],
    url: '/processes/runs',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runs
* @see app/Http/Controllers/Pages/ProcessRunsController.php:18
* @route '/processes/runs'
*/
runs.url = (options?: RouteQueryOptions) => {
    return runs.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runs
* @see app/Http/Controllers/Pages/ProcessRunsController.php:18
* @route '/processes/runs'
*/
runs.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: runs.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runs
* @see app/Http/Controllers/Pages/ProcessRunsController.php:18
* @route '/processes/runs'
*/
runs.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: runs.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runs
* @see app/Http/Controllers/Pages/ProcessRunsController.php:18
* @route '/processes/runs'
*/
const runsForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: runs.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runs
* @see app/Http/Controllers/Pages/ProcessRunsController.php:18
* @route '/processes/runs'
*/
runsForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: runs.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runs
* @see app/Http/Controllers/Pages/ProcessRunsController.php:18
* @route '/processes/runs'
*/
runsForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: runs.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

runs.form = runsForm

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::run
* @see app/Http/Controllers/Pages/ProcessRunsController.php:23
* @route '/processes/runs/{run}'
*/
export const run = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: run.url(args, options),
    method: 'get',
})

run.definition = {
    methods: ["get","head"],
    url: '/processes/runs/{run}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::run
* @see app/Http/Controllers/Pages/ProcessRunsController.php:23
* @route '/processes/runs/{run}'
*/
run.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return run.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::run
* @see app/Http/Controllers/Pages/ProcessRunsController.php:23
* @route '/processes/runs/{run}'
*/
run.get = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: run.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::run
* @see app/Http/Controllers/Pages/ProcessRunsController.php:23
* @route '/processes/runs/{run}'
*/
run.head = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: run.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::run
* @see app/Http/Controllers/Pages/ProcessRunsController.php:23
* @route '/processes/runs/{run}'
*/
const runForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: run.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::run
* @see app/Http/Controllers/Pages/ProcessRunsController.php:23
* @route '/processes/runs/{run}'
*/
runForm.get = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: run.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::run
* @see app/Http/Controllers/Pages/ProcessRunsController.php:23
* @route '/processes/runs/{run}'
*/
runForm.head = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: run.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

run.form = runForm

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runOutcome
* @see app/Http/Controllers/Pages/ProcessRunsController.php:28
* @route '/processes/runs/{run}/outcome'
*/
export const runOutcome = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: runOutcome.url(args, options),
    method: 'get',
})

runOutcome.definition = {
    methods: ["get","head"],
    url: '/processes/runs/{run}/outcome',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runOutcome
* @see app/Http/Controllers/Pages/ProcessRunsController.php:28
* @route '/processes/runs/{run}/outcome'
*/
runOutcome.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return runOutcome.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runOutcome
* @see app/Http/Controllers/Pages/ProcessRunsController.php:28
* @route '/processes/runs/{run}/outcome'
*/
runOutcome.get = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: runOutcome.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runOutcome
* @see app/Http/Controllers/Pages/ProcessRunsController.php:28
* @route '/processes/runs/{run}/outcome'
*/
runOutcome.head = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: runOutcome.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runOutcome
* @see app/Http/Controllers/Pages/ProcessRunsController.php:28
* @route '/processes/runs/{run}/outcome'
*/
const runOutcomeForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: runOutcome.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runOutcome
* @see app/Http/Controllers/Pages/ProcessRunsController.php:28
* @route '/processes/runs/{run}/outcome'
*/
runOutcomeForm.get = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: runOutcome.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ProcessRunsController::runOutcome
* @see app/Http/Controllers/Pages/ProcessRunsController.php:28
* @route '/processes/runs/{run}/outcome'
*/
runOutcomeForm.head = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: runOutcome.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

runOutcome.form = runOutcomeForm

/**
* @see \App\Http\Controllers\ApproveBundlePageController::__invoke
* @see app/Http/Controllers/ApproveBundlePageController.php:20
* @route '/processes/bundles/approval'
*/
export const approveRuleBundle = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approveRuleBundle.url(options),
    method: 'post',
})

approveRuleBundle.definition = {
    methods: ["post"],
    url: '/processes/bundles/approval',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ApproveBundlePageController::__invoke
* @see app/Http/Controllers/ApproveBundlePageController.php:20
* @route '/processes/bundles/approval'
*/
approveRuleBundle.url = (options?: RouteQueryOptions) => {
    return approveRuleBundle.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ApproveBundlePageController::__invoke
* @see app/Http/Controllers/ApproveBundlePageController.php:20
* @route '/processes/bundles/approval'
*/
approveRuleBundle.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approveRuleBundle.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ApproveBundlePageController::__invoke
* @see app/Http/Controllers/ApproveBundlePageController.php:20
* @route '/processes/bundles/approval'
*/
const approveRuleBundleForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approveRuleBundle.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ApproveBundlePageController::__invoke
* @see app/Http/Controllers/ApproveBundlePageController.php:20
* @route '/processes/bundles/approval'
*/
approveRuleBundleForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approveRuleBundle.url(options),
    method: 'post',
})

approveRuleBundle.form = approveRuleBundleForm

/**
* @see \App\Http\Controllers\ApproveSamplePageController::__invoke
* @see app/Http/Controllers/ApproveSamplePageController.php:19
* @route '/processes/requests/{request}/sample-approval'
*/
export const approveSample = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approveSample.url(args, options),
    method: 'post',
})

approveSample.definition = {
    methods: ["post"],
    url: '/processes/requests/{request}/sample-approval',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ApproveSamplePageController::__invoke
* @see app/Http/Controllers/ApproveSamplePageController.php:19
* @route '/processes/requests/{request}/sample-approval'
*/
approveSample.url = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { request: args }
    }

    if (Array.isArray(args)) {
        args = {
            request: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        request: args.request,
    }

    return approveSample.definition.url
            .replace('{request}', parsedArgs.request.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ApproveSamplePageController::__invoke
* @see app/Http/Controllers/ApproveSamplePageController.php:19
* @route '/processes/requests/{request}/sample-approval'
*/
approveSample.post = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approveSample.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ApproveSamplePageController::__invoke
* @see app/Http/Controllers/ApproveSamplePageController.php:19
* @route '/processes/requests/{request}/sample-approval'
*/
const approveSampleForm = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approveSample.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ApproveSamplePageController::__invoke
* @see app/Http/Controllers/ApproveSamplePageController.php:19
* @route '/processes/requests/{request}/sample-approval'
*/
approveSampleForm.post = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approveSample.url(args, options),
    method: 'post',
})

approveSample.form = approveSampleForm

/**
* @see \App\Http\Controllers\ApproveProposalPageController::__invoke
* @see app/Http/Controllers/ApproveProposalPageController.php:19
* @route '/processes/proposals/{proposal}/approval'
*/
export const approveProposal = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approveProposal.url(args, options),
    method: 'post',
})

approveProposal.definition = {
    methods: ["post"],
    url: '/processes/proposals/{proposal}/approval',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ApproveProposalPageController::__invoke
* @see app/Http/Controllers/ApproveProposalPageController.php:19
* @route '/processes/proposals/{proposal}/approval'
*/
approveProposal.url = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return approveProposal.definition.url
            .replace('{proposal}', parsedArgs.proposal.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ApproveProposalPageController::__invoke
* @see app/Http/Controllers/ApproveProposalPageController.php:19
* @route '/processes/proposals/{proposal}/approval'
*/
approveProposal.post = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approveProposal.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ApproveProposalPageController::__invoke
* @see app/Http/Controllers/ApproveProposalPageController.php:19
* @route '/processes/proposals/{proposal}/approval'
*/
const approveProposalForm = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approveProposal.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ApproveProposalPageController::__invoke
* @see app/Http/Controllers/ApproveProposalPageController.php:19
* @route '/processes/proposals/{proposal}/approval'
*/
approveProposalForm.post = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approveProposal.url(args, options),
    method: 'post',
})

approveProposal.form = approveProposalForm

/**
* @see \App\Http\Controllers\RefuseProposalPageController::__invoke
* @see app/Http/Controllers/RefuseProposalPageController.php:19
* @route '/processes/proposals/{proposal}/rejection'
*/
export const refuseProposal = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: refuseProposal.url(args, options),
    method: 'post',
})

refuseProposal.definition = {
    methods: ["post"],
    url: '/processes/proposals/{proposal}/rejection',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\RefuseProposalPageController::__invoke
* @see app/Http/Controllers/RefuseProposalPageController.php:19
* @route '/processes/proposals/{proposal}/rejection'
*/
refuseProposal.url = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return refuseProposal.definition.url
            .replace('{proposal}', parsedArgs.proposal.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RefuseProposalPageController::__invoke
* @see app/Http/Controllers/RefuseProposalPageController.php:19
* @route '/processes/proposals/{proposal}/rejection'
*/
refuseProposal.post = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: refuseProposal.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RefuseProposalPageController::__invoke
* @see app/Http/Controllers/RefuseProposalPageController.php:19
* @route '/processes/proposals/{proposal}/rejection'
*/
const refuseProposalForm = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: refuseProposal.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RefuseProposalPageController::__invoke
* @see app/Http/Controllers/RefuseProposalPageController.php:19
* @route '/processes/proposals/{proposal}/rejection'
*/
refuseProposalForm.post = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: refuseProposal.url(args, options),
    method: 'post',
})

refuseProposal.form = refuseProposalForm

/**
* @see \App\Http\Controllers\RetireRulePageController::__invoke
* @see app/Http/Controllers/RetireRulePageController.php:19
* @route '/processes/rules/{rule}/retirement'
*/
export const retireRule = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retireRule.url(args, options),
    method: 'post',
})

retireRule.definition = {
    methods: ["post"],
    url: '/processes/rules/{rule}/retirement',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\RetireRulePageController::__invoke
* @see app/Http/Controllers/RetireRulePageController.php:19
* @route '/processes/rules/{rule}/retirement'
*/
retireRule.url = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { rule: args }
    }

    if (Array.isArray(args)) {
        args = {
            rule: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        rule: args.rule,
    }

    return retireRule.definition.url
            .replace('{rule}', parsedArgs.rule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RetireRulePageController::__invoke
* @see app/Http/Controllers/RetireRulePageController.php:19
* @route '/processes/rules/{rule}/retirement'
*/
retireRule.post = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retireRule.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RetireRulePageController::__invoke
* @see app/Http/Controllers/RetireRulePageController.php:19
* @route '/processes/rules/{rule}/retirement'
*/
const retireRuleForm = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: retireRule.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RetireRulePageController::__invoke
* @see app/Http/Controllers/RetireRulePageController.php:19
* @route '/processes/rules/{rule}/retirement'
*/
retireRuleForm.post = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: retireRule.url(args, options),
    method: 'post',
})

retireRule.form = retireRuleForm

/**
* @see \App\Http\Controllers\RestoreRulePageController::__invoke
* @see app/Http/Controllers/RestoreRulePageController.php:19
* @route '/processes/rules/{rule}/restoration'
*/
export const restoreRule = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: restoreRule.url(args, options),
    method: 'post',
})

restoreRule.definition = {
    methods: ["post"],
    url: '/processes/rules/{rule}/restoration',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\RestoreRulePageController::__invoke
* @see app/Http/Controllers/RestoreRulePageController.php:19
* @route '/processes/rules/{rule}/restoration'
*/
restoreRule.url = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { rule: args }
    }

    if (Array.isArray(args)) {
        args = {
            rule: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        rule: args.rule,
    }

    return restoreRule.definition.url
            .replace('{rule}', parsedArgs.rule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RestoreRulePageController::__invoke
* @see app/Http/Controllers/RestoreRulePageController.php:19
* @route '/processes/rules/{rule}/restoration'
*/
restoreRule.post = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: restoreRule.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RestoreRulePageController::__invoke
* @see app/Http/Controllers/RestoreRulePageController.php:19
* @route '/processes/rules/{rule}/restoration'
*/
const restoreRuleForm = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: restoreRule.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RestoreRulePageController::__invoke
* @see app/Http/Controllers/RestoreRulePageController.php:19
* @route '/processes/rules/{rule}/restoration'
*/
restoreRuleForm.post = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: restoreRule.url(args, options),
    method: 'post',
})

restoreRule.form = restoreRuleForm

/**
* @see \App\Http\Controllers\StopRunPageController::__invoke
* @see app/Http/Controllers/StopRunPageController.php:19
* @route '/processes/runs/{run}/stop'
*/
export const stopRun = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: stopRun.url(args, options),
    method: 'post',
})

stopRun.definition = {
    methods: ["post"],
    url: '/processes/runs/{run}/stop',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\StopRunPageController::__invoke
* @see app/Http/Controllers/StopRunPageController.php:19
* @route '/processes/runs/{run}/stop'
*/
stopRun.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return stopRun.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\StopRunPageController::__invoke
* @see app/Http/Controllers/StopRunPageController.php:19
* @route '/processes/runs/{run}/stop'
*/
stopRun.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: stopRun.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\StopRunPageController::__invoke
* @see app/Http/Controllers/StopRunPageController.php:19
* @route '/processes/runs/{run}/stop'
*/
const stopRunForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: stopRun.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\StopRunPageController::__invoke
* @see app/Http/Controllers/StopRunPageController.php:19
* @route '/processes/runs/{run}/stop'
*/
stopRunForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: stopRun.url(args, options),
    method: 'post',
})

stopRun.form = stopRunForm

/**
* @see \App\Http\Controllers\CleanRunPageController::__invoke
* @see app/Http/Controllers/CleanRunPageController.php:19
* @route '/processes/runs/{run}/clean'
*/
export const cleanRun = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cleanRun.url(args, options),
    method: 'post',
})

cleanRun.definition = {
    methods: ["post"],
    url: '/processes/runs/{run}/clean',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CleanRunPageController::__invoke
* @see app/Http/Controllers/CleanRunPageController.php:19
* @route '/processes/runs/{run}/clean'
*/
cleanRun.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return cleanRun.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\CleanRunPageController::__invoke
* @see app/Http/Controllers/CleanRunPageController.php:19
* @route '/processes/runs/{run}/clean'
*/
cleanRun.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cleanRun.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CleanRunPageController::__invoke
* @see app/Http/Controllers/CleanRunPageController.php:19
* @route '/processes/runs/{run}/clean'
*/
const cleanRunForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cleanRun.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CleanRunPageController::__invoke
* @see app/Http/Controllers/CleanRunPageController.php:19
* @route '/processes/runs/{run}/clean'
*/
cleanRunForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cleanRun.url(args, options),
    method: 'post',
})

cleanRun.form = cleanRunForm

/**
* @see \App\Http\Controllers\VerifyRestoredOutputPageController::__invoke
* @see app/Http/Controllers/VerifyRestoredOutputPageController.php:19
* @route '/processes/runs/{run}/restored-output-check'
*/
export const verifyRestoredOutput = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verifyRestoredOutput.url(args, options),
    method: 'post',
})

verifyRestoredOutput.definition = {
    methods: ["post"],
    url: '/processes/runs/{run}/restored-output-check',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\VerifyRestoredOutputPageController::__invoke
* @see app/Http/Controllers/VerifyRestoredOutputPageController.php:19
* @route '/processes/runs/{run}/restored-output-check'
*/
verifyRestoredOutput.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return verifyRestoredOutput.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\VerifyRestoredOutputPageController::__invoke
* @see app/Http/Controllers/VerifyRestoredOutputPageController.php:19
* @route '/processes/runs/{run}/restored-output-check'
*/
verifyRestoredOutput.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: verifyRestoredOutput.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\VerifyRestoredOutputPageController::__invoke
* @see app/Http/Controllers/VerifyRestoredOutputPageController.php:19
* @route '/processes/runs/{run}/restored-output-check'
*/
const verifyRestoredOutputForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verifyRestoredOutput.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\VerifyRestoredOutputPageController::__invoke
* @see app/Http/Controllers/VerifyRestoredOutputPageController.php:19
* @route '/processes/runs/{run}/restored-output-check'
*/
verifyRestoredOutputForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: verifyRestoredOutput.url(args, options),
    method: 'post',
})

verifyRestoredOutput.form = verifyRestoredOutputForm

/**
* @see \App\Http\Controllers\StopLeftoverProcessesPageController::__invoke
* @see app/Http/Controllers/StopLeftoverProcessesPageController.php:16
* @route '/processes/runs/{run}/leftovers/stop'
*/
export const stopLeftovers = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: stopLeftovers.url(args, options),
    method: 'post',
})

stopLeftovers.definition = {
    methods: ["post"],
    url: '/processes/runs/{run}/leftovers/stop',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\StopLeftoverProcessesPageController::__invoke
* @see app/Http/Controllers/StopLeftoverProcessesPageController.php:16
* @route '/processes/runs/{run}/leftovers/stop'
*/
stopLeftovers.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return stopLeftovers.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\StopLeftoverProcessesPageController::__invoke
* @see app/Http/Controllers/StopLeftoverProcessesPageController.php:16
* @route '/processes/runs/{run}/leftovers/stop'
*/
stopLeftovers.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: stopLeftovers.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\StopLeftoverProcessesPageController::__invoke
* @see app/Http/Controllers/StopLeftoverProcessesPageController.php:16
* @route '/processes/runs/{run}/leftovers/stop'
*/
const stopLeftoversForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: stopLeftovers.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\StopLeftoverProcessesPageController::__invoke
* @see app/Http/Controllers/StopLeftoverProcessesPageController.php:16
* @route '/processes/runs/{run}/leftovers/stop'
*/
stopLeftoversForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: stopLeftovers.url(args, options),
    method: 'post',
})

stopLeftovers.form = stopLeftoversForm

/**
* @see \App\Http\Controllers\RevokeRunOutcomeAccessPageController::__invoke
* @see app/Http/Controllers/RevokeRunOutcomeAccessPageController.php:16
* @route '/processes/runs/{run}/outcome/revocation'
*/
export const revokeOutcome = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: revokeOutcome.url(args, options),
    method: 'post',
})

revokeOutcome.definition = {
    methods: ["post"],
    url: '/processes/runs/{run}/outcome/revocation',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\RevokeRunOutcomeAccessPageController::__invoke
* @see app/Http/Controllers/RevokeRunOutcomeAccessPageController.php:16
* @route '/processes/runs/{run}/outcome/revocation'
*/
revokeOutcome.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return revokeOutcome.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RevokeRunOutcomeAccessPageController::__invoke
* @see app/Http/Controllers/RevokeRunOutcomeAccessPageController.php:16
* @route '/processes/runs/{run}/outcome/revocation'
*/
revokeOutcome.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: revokeOutcome.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RevokeRunOutcomeAccessPageController::__invoke
* @see app/Http/Controllers/RevokeRunOutcomeAccessPageController.php:16
* @route '/processes/runs/{run}/outcome/revocation'
*/
const revokeOutcomeForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: revokeOutcome.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RevokeRunOutcomeAccessPageController::__invoke
* @see app/Http/Controllers/RevokeRunOutcomeAccessPageController.php:16
* @route '/processes/runs/{run}/outcome/revocation'
*/
revokeOutcomeForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: revokeOutcome.url(args, options),
    method: 'post',
})

revokeOutcome.form = revokeOutcomeForm

/**
* @see \App\Http\Controllers\ReassessSegmentOutputPageController::__invoke
* @see app/Http/Controllers/ReassessSegmentOutputPageController.php:16
* @route '/processes/runs/{run}/segments/{segment}/result/replay'
*/
export const reassessSegmentOutput = (args: { run: string | number, segment: string | number } | [run: string | number, segment: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reassessSegmentOutput.url(args, options),
    method: 'post',
})

reassessSegmentOutput.definition = {
    methods: ["post"],
    url: '/processes/runs/{run}/segments/{segment}/result/replay',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ReassessSegmentOutputPageController::__invoke
* @see app/Http/Controllers/ReassessSegmentOutputPageController.php:16
* @route '/processes/runs/{run}/segments/{segment}/result/replay'
*/
reassessSegmentOutput.url = (args: { run: string | number, segment: string | number } | [run: string | number, segment: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            run: args[0],
            segment: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
        segment: args.segment,
    }

    return reassessSegmentOutput.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace('{segment}', parsedArgs.segment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ReassessSegmentOutputPageController::__invoke
* @see app/Http/Controllers/ReassessSegmentOutputPageController.php:16
* @route '/processes/runs/{run}/segments/{segment}/result/replay'
*/
reassessSegmentOutput.post = (args: { run: string | number, segment: string | number } | [run: string | number, segment: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reassessSegmentOutput.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ReassessSegmentOutputPageController::__invoke
* @see app/Http/Controllers/ReassessSegmentOutputPageController.php:16
* @route '/processes/runs/{run}/segments/{segment}/result/replay'
*/
const reassessSegmentOutputForm = (args: { run: string | number, segment: string | number } | [run: string | number, segment: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reassessSegmentOutput.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ReassessSegmentOutputPageController::__invoke
* @see app/Http/Controllers/ReassessSegmentOutputPageController.php:16
* @route '/processes/runs/{run}/segments/{segment}/result/replay'
*/
reassessSegmentOutputForm.post = (args: { run: string | number, segment: string | number } | [run: string | number, segment: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reassessSegmentOutput.url(args, options),
    method: 'post',
})

reassessSegmentOutput.form = reassessSegmentOutputForm

/**
* @see \App\Http\Controllers\CancelRuleProposalPageController::__invoke
* @see app/Http/Controllers/CancelRuleProposalPageController.php:16
* @route '/processes/proposals/{proposal}/cancellation'
*/
export const cancelProposal = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancelProposal.url(args, options),
    method: 'post',
})

cancelProposal.definition = {
    methods: ["post"],
    url: '/processes/proposals/{proposal}/cancellation',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CancelRuleProposalPageController::__invoke
* @see app/Http/Controllers/CancelRuleProposalPageController.php:16
* @route '/processes/proposals/{proposal}/cancellation'
*/
cancelProposal.url = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return cancelProposal.definition.url
            .replace('{proposal}', parsedArgs.proposal.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\CancelRuleProposalPageController::__invoke
* @see app/Http/Controllers/CancelRuleProposalPageController.php:16
* @route '/processes/proposals/{proposal}/cancellation'
*/
cancelProposal.post = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancelProposal.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CancelRuleProposalPageController::__invoke
* @see app/Http/Controllers/CancelRuleProposalPageController.php:16
* @route '/processes/proposals/{proposal}/cancellation'
*/
const cancelProposalForm = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelProposal.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CancelRuleProposalPageController::__invoke
* @see app/Http/Controllers/CancelRuleProposalPageController.php:16
* @route '/processes/proposals/{proposal}/cancellation'
*/
cancelProposalForm.post = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelProposal.url(args, options),
    method: 'post',
})

cancelProposal.form = cancelProposalForm

/**
* @see \App\Http\Controllers\CancelShellRequestPageController::__invoke
* @see app/Http/Controllers/CancelShellRequestPageController.php:16
* @route '/processes/requests/{request}/cancellation'
*/
export const cancelRequest = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancelRequest.url(args, options),
    method: 'post',
})

cancelRequest.definition = {
    methods: ["post"],
    url: '/processes/requests/{request}/cancellation',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CancelShellRequestPageController::__invoke
* @see app/Http/Controllers/CancelShellRequestPageController.php:16
* @route '/processes/requests/{request}/cancellation'
*/
cancelRequest.url = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { request: args }
    }

    if (Array.isArray(args)) {
        args = {
            request: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        request: args.request,
    }

    return cancelRequest.definition.url
            .replace('{request}', parsedArgs.request.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\CancelShellRequestPageController::__invoke
* @see app/Http/Controllers/CancelShellRequestPageController.php:16
* @route '/processes/requests/{request}/cancellation'
*/
cancelRequest.post = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancelRequest.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CancelShellRequestPageController::__invoke
* @see app/Http/Controllers/CancelShellRequestPageController.php:16
* @route '/processes/requests/{request}/cancellation'
*/
const cancelRequestForm = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelRequest.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CancelShellRequestPageController::__invoke
* @see app/Http/Controllers/CancelShellRequestPageController.php:16
* @route '/processes/requests/{request}/cancellation'
*/
cancelRequestForm.post = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelRequest.url(args, options),
    method: 'post',
})

cancelRequest.form = cancelRequestForm

/**
* @see \App\Http\Controllers\ImportRuleProposalsPageController::__invoke
* @see app/Http/Controllers/ImportRuleProposalsPageController.php:17
* @route '/processes/proposals/import'
*/
export const importProposals = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importProposals.url(options),
    method: 'post',
})

importProposals.definition = {
    methods: ["post"],
    url: '/processes/proposals/import',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ImportRuleProposalsPageController::__invoke
* @see app/Http/Controllers/ImportRuleProposalsPageController.php:17
* @route '/processes/proposals/import'
*/
importProposals.url = (options?: RouteQueryOptions) => {
    return importProposals.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ImportRuleProposalsPageController::__invoke
* @see app/Http/Controllers/ImportRuleProposalsPageController.php:17
* @route '/processes/proposals/import'
*/
importProposals.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: importProposals.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ImportRuleProposalsPageController::__invoke
* @see app/Http/Controllers/ImportRuleProposalsPageController.php:17
* @route '/processes/proposals/import'
*/
const importProposalsForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: importProposals.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ImportRuleProposalsPageController::__invoke
* @see app/Http/Controllers/ImportRuleProposalsPageController.php:17
* @route '/processes/proposals/import'
*/
importProposalsForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: importProposals.url(options),
    method: 'post',
})

importProposals.form = importProposalsForm

/**
* @see \App\Http\Controllers\IssueEvidencePermitPageController::__invoke
* @see app/Http/Controllers/IssueEvidencePermitPageController.php:18
* @route '/processes/evidence/permits'
*/
export const issueEvidencePermit = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: issueEvidencePermit.url(options),
    method: 'post',
})

issueEvidencePermit.definition = {
    methods: ["post"],
    url: '/processes/evidence/permits',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\IssueEvidencePermitPageController::__invoke
* @see app/Http/Controllers/IssueEvidencePermitPageController.php:18
* @route '/processes/evidence/permits'
*/
issueEvidencePermit.url = (options?: RouteQueryOptions) => {
    return issueEvidencePermit.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\IssueEvidencePermitPageController::__invoke
* @see app/Http/Controllers/IssueEvidencePermitPageController.php:18
* @route '/processes/evidence/permits'
*/
issueEvidencePermit.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: issueEvidencePermit.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\IssueEvidencePermitPageController::__invoke
* @see app/Http/Controllers/IssueEvidencePermitPageController.php:18
* @route '/processes/evidence/permits'
*/
const issueEvidencePermitForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: issueEvidencePermit.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\IssueEvidencePermitPageController::__invoke
* @see app/Http/Controllers/IssueEvidencePermitPageController.php:18
* @route '/processes/evidence/permits'
*/
issueEvidencePermitForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: issueEvidencePermit.url(options),
    method: 'post',
})

issueEvidencePermit.form = issueEvidencePermitForm

/**
* @see \App\Http\Controllers\RevokeShellPermissionsPageController::__invoke
* @see app/Http/Controllers/RevokeShellPermissionsPageController.php:16
* @route '/processes/permissions/revocation'
*/
export const revokeShellPermissions = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: revokeShellPermissions.url(options),
    method: 'post',
})

revokeShellPermissions.definition = {
    methods: ["post"],
    url: '/processes/permissions/revocation',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\RevokeShellPermissionsPageController::__invoke
* @see app/Http/Controllers/RevokeShellPermissionsPageController.php:16
* @route '/processes/permissions/revocation'
*/
revokeShellPermissions.url = (options?: RouteQueryOptions) => {
    return revokeShellPermissions.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RevokeShellPermissionsPageController::__invoke
* @see app/Http/Controllers/RevokeShellPermissionsPageController.php:16
* @route '/processes/permissions/revocation'
*/
revokeShellPermissions.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: revokeShellPermissions.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RevokeShellPermissionsPageController::__invoke
* @see app/Http/Controllers/RevokeShellPermissionsPageController.php:16
* @route '/processes/permissions/revocation'
*/
const revokeShellPermissionsForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: revokeShellPermissions.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RevokeShellPermissionsPageController::__invoke
* @see app/Http/Controllers/RevokeShellPermissionsPageController.php:16
* @route '/processes/permissions/revocation'
*/
revokeShellPermissionsForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: revokeShellPermissions.url(options),
    method: 'post',
})

revokeShellPermissions.form = revokeShellPermissionsForm

/**
* @see \App\Http\Controllers\SaveShellRulePageController::__invoke
* @see app/Http/Controllers/SaveShellRulePageController.php:18
* @route '/processes/rules/save'
*/
export const saveShellRule = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveShellRule.url(options),
    method: 'post',
})

saveShellRule.definition = {
    methods: ["post"],
    url: '/processes/rules/save',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SaveShellRulePageController::__invoke
* @see app/Http/Controllers/SaveShellRulePageController.php:18
* @route '/processes/rules/save'
*/
saveShellRule.url = (options?: RouteQueryOptions) => {
    return saveShellRule.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SaveShellRulePageController::__invoke
* @see app/Http/Controllers/SaveShellRulePageController.php:18
* @route '/processes/rules/save'
*/
saveShellRule.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveShellRule.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SaveShellRulePageController::__invoke
* @see app/Http/Controllers/SaveShellRulePageController.php:18
* @route '/processes/rules/save'
*/
const saveShellRuleForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveShellRule.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SaveShellRulePageController::__invoke
* @see app/Http/Controllers/SaveShellRulePageController.php:18
* @route '/processes/rules/save'
*/
saveShellRuleForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveShellRule.url(options),
    method: 'post',
})

saveShellRule.form = saveShellRuleForm

/**
* @see \App\Http\Controllers\ReviseRuleProposalPageController::__invoke
* @see app/Http/Controllers/ReviseRuleProposalPageController.php:17
* @route '/processes/proposals/{proposal}/revision'
*/
export const reviseProposal = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reviseProposal.url(args, options),
    method: 'post',
})

reviseProposal.definition = {
    methods: ["post"],
    url: '/processes/proposals/{proposal}/revision',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\ReviseRuleProposalPageController::__invoke
* @see app/Http/Controllers/ReviseRuleProposalPageController.php:17
* @route '/processes/proposals/{proposal}/revision'
*/
reviseProposal.url = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return reviseProposal.definition.url
            .replace('{proposal}', parsedArgs.proposal.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ReviseRuleProposalPageController::__invoke
* @see app/Http/Controllers/ReviseRuleProposalPageController.php:17
* @route '/processes/proposals/{proposal}/revision'
*/
reviseProposal.post = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reviseProposal.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ReviseRuleProposalPageController::__invoke
* @see app/Http/Controllers/ReviseRuleProposalPageController.php:17
* @route '/processes/proposals/{proposal}/revision'
*/
const reviseProposalForm = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reviseProposal.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ReviseRuleProposalPageController::__invoke
* @see app/Http/Controllers/ReviseRuleProposalPageController.php:17
* @route '/processes/proposals/{proposal}/revision'
*/
reviseProposalForm.post = (args: { proposal: string | number } | [proposal: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reviseProposal.url(args, options),
    method: 'post',
})

reviseProposal.form = reviseProposalForm

const processes = {
    shellRequests: Object.assign(shellRequests, shellRequests),
    shellRequest: Object.assign(shellRequest, shellRequest),
    runs: Object.assign(runs, runs),
    run: Object.assign(run, run),
    runOutcome: Object.assign(runOutcome, runOutcome),
    approveRuleBundle: Object.assign(approveRuleBundle, approveRuleBundle),
    approveSample: Object.assign(approveSample, approveSample),
    approveProposal: Object.assign(approveProposal, approveProposal),
    refuseProposal: Object.assign(refuseProposal, refuseProposal),
    retireRule: Object.assign(retireRule, retireRule),
    restoreRule: Object.assign(restoreRule, restoreRule),
    stopRun: Object.assign(stopRun, stopRun),
    cleanRun: Object.assign(cleanRun, cleanRun),
    verifyRestoredOutput: Object.assign(verifyRestoredOutput, verifyRestoredOutput),
    stopLeftovers: Object.assign(stopLeftovers, stopLeftovers),
    revokeOutcome: Object.assign(revokeOutcome, revokeOutcome),
    reassessSegmentOutput: Object.assign(reassessSegmentOutput, reassessSegmentOutput),
    cancelProposal: Object.assign(cancelProposal, cancelProposal),
    cancelRequest: Object.assign(cancelRequest, cancelRequest),
    importProposals: Object.assign(importProposals, importProposals),
    issueEvidencePermit: Object.assign(issueEvidencePermit, issueEvidencePermit),
    revokeShellPermissions: Object.assign(revokeShellPermissions, revokeShellPermissions),
    saveShellRule: Object.assign(saveShellRule, saveShellRule),
    reviseProposal: Object.assign(reviseProposal, reviseProposal),
}

export default processes