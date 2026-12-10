import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations'
*/
export const list = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: list.url(options),
    method: 'get',
})

list.definition = {
    methods: ["get","head"],
    url: '/integrations',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations'
*/
list.url = (options?: RouteQueryOptions) => {
    return list.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations'
*/
list.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: list.url(options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations'
*/
list.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: list.url(options),
    method: 'head',
})

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations'
*/
const listForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url(options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations'
*/
listForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url(options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations'
*/
listForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

list.form = listForm

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations/{integration}'
*/
export const integration = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: integration.url(args, options),
    method: 'get',
})

integration.definition = {
    methods: ["get","head"],
    url: '/integrations/{integration}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations/{integration}'
*/
integration.url = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { integration: args }
    }

    if (Array.isArray(args)) {
        args = {
            integration: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        integration: args.integration,
    }

    return integration.definition.url
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations/{integration}'
*/
integration.get = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: integration.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations/{integration}'
*/
integration.head = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: integration.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations/{integration}'
*/
const integrationForm = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: integration.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations/{integration}'
*/
integrationForm.get = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: integration.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations/{integration}'
*/
integrationForm.head = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: integration.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

integration.form = integrationForm

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenController.php:31
* @route '/integrations/github/token'
*/
export const githubToken = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubToken.url(options),
    method: 'post',
})

githubToken.definition = {
    methods: ["post"],
    url: '/integrations/github/token',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenController.php:31
* @route '/integrations/github/token'
*/
githubToken.url = (options?: RouteQueryOptions) => {
    return githubToken.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenController.php:31
* @route '/integrations/github/token'
*/
githubToken.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubToken.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenController.php:31
* @route '/integrations/github/token'
*/
const githubTokenForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubToken.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenController.php:31
* @route '/integrations/github/token'
*/
githubTokenForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubToken.url(options),
    method: 'post',
})

githubToken.form = githubTokenForm

/**
* @see \Domain\Integrations\Http\Controllers\ConnectLocalGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectLocalGithubController.php:18
* @route '/integrations/github/local-cli'
*/
export const githubLocalCli = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubLocalCli.url(options),
    method: 'post',
})

githubLocalCli.definition = {
    methods: ["post"],
    url: '/integrations/github/local-cli',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ConnectLocalGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectLocalGithubController.php:18
* @route '/integrations/github/local-cli'
*/
githubLocalCli.url = (options?: RouteQueryOptions) => {
    return githubLocalCli.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ConnectLocalGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectLocalGithubController.php:18
* @route '/integrations/github/local-cli'
*/
githubLocalCli.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubLocalCli.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ConnectLocalGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectLocalGithubController.php:18
* @route '/integrations/github/local-cli'
*/
const githubLocalCliForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubLocalCli.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ConnectLocalGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectLocalGithubController.php:18
* @route '/integrations/github/local-cli'
*/
githubLocalCliForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubLocalCli.url(options),
    method: 'post',
})

githubLocalCli.form = githubLocalCliForm

/**
* @see \Domain\Integrations\Http\Controllers\StartGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/StartGithubDeviceLoginController.php:13
* @route '/integrations/github/sign-in'
*/
export const githubSignIn = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubSignIn.url(options),
    method: 'post',
})

githubSignIn.definition = {
    methods: ["post"],
    url: '/integrations/github/sign-in',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\StartGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/StartGithubDeviceLoginController.php:13
* @route '/integrations/github/sign-in'
*/
githubSignIn.url = (options?: RouteQueryOptions) => {
    return githubSignIn.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\StartGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/StartGithubDeviceLoginController.php:13
* @route '/integrations/github/sign-in'
*/
githubSignIn.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubSignIn.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\StartGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/StartGithubDeviceLoginController.php:13
* @route '/integrations/github/sign-in'
*/
const githubSignInForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubSignIn.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\StartGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/StartGithubDeviceLoginController.php:13
* @route '/integrations/github/sign-in'
*/
githubSignInForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubSignIn.url(options),
    method: 'post',
})

githubSignIn.form = githubSignInForm

/**
* @see \Domain\Integrations\Http\Controllers\PollGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/PollGithubDeviceLoginController.php:19
* @route '/integrations/github/sign-in/poll'
*/
export const githubSignInPoll = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubSignInPoll.url(options),
    method: 'post',
})

githubSignInPoll.definition = {
    methods: ["post"],
    url: '/integrations/github/sign-in/poll',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\PollGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/PollGithubDeviceLoginController.php:19
* @route '/integrations/github/sign-in/poll'
*/
githubSignInPoll.url = (options?: RouteQueryOptions) => {
    return githubSignInPoll.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\PollGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/PollGithubDeviceLoginController.php:19
* @route '/integrations/github/sign-in/poll'
*/
githubSignInPoll.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubSignInPoll.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\PollGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/PollGithubDeviceLoginController.php:19
* @route '/integrations/github/sign-in/poll'
*/
const githubSignInPollForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubSignInPoll.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\PollGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/PollGithubDeviceLoginController.php:19
* @route '/integrations/github/sign-in/poll'
*/
githubSignInPollForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubSignInPoll.url(options),
    method: 'post',
})

githubSignInPoll.form = githubSignInPollForm

/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubDeviceLoginController.php:17
* @route '/integrations/github/sign-in/cancel'
*/
export const githubSignInCancel = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubSignInCancel.url(options),
    method: 'post',
})

githubSignInCancel.definition = {
    methods: ["post"],
    url: '/integrations/github/sign-in/cancel',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubDeviceLoginController.php:17
* @route '/integrations/github/sign-in/cancel'
*/
githubSignInCancel.url = (options?: RouteQueryOptions) => {
    return githubSignInCancel.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubDeviceLoginController.php:17
* @route '/integrations/github/sign-in/cancel'
*/
githubSignInCancel.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubSignInCancel.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubDeviceLoginController.php:17
* @route '/integrations/github/sign-in/cancel'
*/
const githubSignInCancelForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubSignInCancel.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubDeviceLoginController.php:17
* @route '/integrations/github/sign-in/cancel'
*/
githubSignInCancelForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubSignInCancel.url(options),
    method: 'post',
})

githubSignInCancel.form = githubSignInCancelForm

/**
* @see \Domain\Integrations\Http\Controllers\IssueGithubHandoverController::__invoke
* @see domain/Integrations/src/Http/Controllers/IssueGithubHandoverController.php:24
* @route '/integrations/github/handovers'
*/
export const githubHandovers = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubHandovers.url(options),
    method: 'post',
})

githubHandovers.definition = {
    methods: ["post"],
    url: '/integrations/github/handovers',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\IssueGithubHandoverController::__invoke
* @see domain/Integrations/src/Http/Controllers/IssueGithubHandoverController.php:24
* @route '/integrations/github/handovers'
*/
githubHandovers.url = (options?: RouteQueryOptions) => {
    return githubHandovers.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\IssueGithubHandoverController::__invoke
* @see domain/Integrations/src/Http/Controllers/IssueGithubHandoverController.php:24
* @route '/integrations/github/handovers'
*/
githubHandovers.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubHandovers.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\IssueGithubHandoverController::__invoke
* @see domain/Integrations/src/Http/Controllers/IssueGithubHandoverController.php:24
* @route '/integrations/github/handovers'
*/
const githubHandoversForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubHandovers.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\IssueGithubHandoverController::__invoke
* @see domain/Integrations/src/Http/Controllers/IssueGithubHandoverController.php:24
* @route '/integrations/github/handovers'
*/
githubHandoversForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubHandovers.url(options),
    method: 'post',
})

githubHandovers.form = githubHandoversForm

/**
* @see \Domain\Integrations\Http\Controllers\ImportGithubRepositoryController::__invoke
* @see domain/Integrations/src/Http/Controllers/ImportGithubRepositoryController.php:20
* @route '/integrations/github/imports'
*/
export const githubImports = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubImports.url(options),
    method: 'post',
})

githubImports.definition = {
    methods: ["post"],
    url: '/integrations/github/imports',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ImportGithubRepositoryController::__invoke
* @see domain/Integrations/src/Http/Controllers/ImportGithubRepositoryController.php:20
* @route '/integrations/github/imports'
*/
githubImports.url = (options?: RouteQueryOptions) => {
    return githubImports.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ImportGithubRepositoryController::__invoke
* @see domain/Integrations/src/Http/Controllers/ImportGithubRepositoryController.php:20
* @route '/integrations/github/imports'
*/
githubImports.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubImports.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ImportGithubRepositoryController::__invoke
* @see domain/Integrations/src/Http/Controllers/ImportGithubRepositoryController.php:20
* @route '/integrations/github/imports'
*/
const githubImportsForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubImports.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ImportGithubRepositoryController::__invoke
* @see domain/Integrations/src/Http/Controllers/ImportGithubRepositoryController.php:20
* @route '/integrations/github/imports'
*/
githubImportsForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubImports.url(options),
    method: 'post',
})

githubImports.form = githubImportsForm

/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubCloneController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubCloneController.php:16
* @route '/integrations/github/imports/{import}/cancel'
*/
export const githubCancelImport = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubCancelImport.url(args, options),
    method: 'post',
})

githubCancelImport.definition = {
    methods: ["post"],
    url: '/integrations/github/imports/{import}/cancel',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubCloneController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubCloneController.php:16
* @route '/integrations/github/imports/{import}/cancel'
*/
githubCancelImport.url = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { import: args }
    }

    if (Array.isArray(args)) {
        args = {
            import: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        import: args.import,
    }

    return githubCancelImport.definition.url
            .replace('{import}', parsedArgs.import.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubCloneController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubCloneController.php:16
* @route '/integrations/github/imports/{import}/cancel'
*/
githubCancelImport.post = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubCancelImport.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubCloneController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubCloneController.php:16
* @route '/integrations/github/imports/{import}/cancel'
*/
const githubCancelImportForm = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubCancelImport.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubCloneController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubCloneController.php:16
* @route '/integrations/github/imports/{import}/cancel'
*/
githubCancelImportForm.post = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubCancelImport.url(args, options),
    method: 'post',
})

githubCancelImport.form = githubCancelImportForm

/**
* @see \Domain\Integrations\Http\Controllers\DisconnectGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/DisconnectGithubController.php:19
* @route '/integrations/github/disconnect'
*/
export const githubDisconnect = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubDisconnect.url(options),
    method: 'post',
})

githubDisconnect.definition = {
    methods: ["post"],
    url: '/integrations/github/disconnect',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\DisconnectGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/DisconnectGithubController.php:19
* @route '/integrations/github/disconnect'
*/
githubDisconnect.url = (options?: RouteQueryOptions) => {
    return githubDisconnect.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\DisconnectGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/DisconnectGithubController.php:19
* @route '/integrations/github/disconnect'
*/
githubDisconnect.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubDisconnect.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\DisconnectGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/DisconnectGithubController.php:19
* @route '/integrations/github/disconnect'
*/
const githubDisconnectForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubDisconnect.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\DisconnectGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/DisconnectGithubController.php:19
* @route '/integrations/github/disconnect'
*/
githubDisconnectForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubDisconnect.url(options),
    method: 'post',
})

githubDisconnect.form = githubDisconnectForm

/**
* @see \Domain\Integrations\Http\Controllers\GithubHandoverScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/GithubHandoverScriptController.php:17
* @route '/integrations/github/{code}.sh'
*/
export const githubHandoverScript = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: githubHandoverScript.url(args, options),
    method: 'get',
})

githubHandoverScript.definition = {
    methods: ["get","head"],
    url: '/integrations/github/{code}.sh',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\GithubHandoverScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/GithubHandoverScriptController.php:17
* @route '/integrations/github/{code}.sh'
*/
githubHandoverScript.url = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { code: args }
    }

    if (Array.isArray(args)) {
        args = {
            code: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        code: args.code,
    }

    return githubHandoverScript.definition.url
            .replace('{code}', parsedArgs.code.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\GithubHandoverScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/GithubHandoverScriptController.php:17
* @route '/integrations/github/{code}.sh'
*/
githubHandoverScript.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: githubHandoverScript.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubHandoverScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/GithubHandoverScriptController.php:17
* @route '/integrations/github/{code}.sh'
*/
githubHandoverScript.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: githubHandoverScript.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubHandoverScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/GithubHandoverScriptController.php:17
* @route '/integrations/github/{code}.sh'
*/
const githubHandoverScriptForm = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: githubHandoverScript.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubHandoverScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/GithubHandoverScriptController.php:17
* @route '/integrations/github/{code}.sh'
*/
githubHandoverScriptForm.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: githubHandoverScript.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubHandoverScriptController::__invoke
* @see domain/Integrations/src/Http/Controllers/GithubHandoverScriptController.php:17
* @route '/integrations/github/{code}.sh'
*/
githubHandoverScriptForm.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: githubHandoverScript.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

githubHandoverScript.form = githubHandoverScriptForm

/**
* @see \Domain\Integrations\Http\Controllers\HandOverGithubLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/HandOverGithubLoginController.php:28
* @route '/integrations/github/handover'
*/
export const githubHandover = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubHandover.url(options),
    method: 'post',
})

githubHandover.definition = {
    methods: ["post"],
    url: '/integrations/github/handover',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\HandOverGithubLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/HandOverGithubLoginController.php:28
* @route '/integrations/github/handover'
*/
githubHandover.url = (options?: RouteQueryOptions) => {
    return githubHandover.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\HandOverGithubLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/HandOverGithubLoginController.php:28
* @route '/integrations/github/handover'
*/
githubHandover.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubHandover.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\HandOverGithubLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/HandOverGithubLoginController.php:28
* @route '/integrations/github/handover'
*/
const githubHandoverForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubHandover.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\HandOverGithubLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/HandOverGithubLoginController.php:28
* @route '/integrations/github/handover'
*/
githubHandoverForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubHandover.url(options),
    method: 'post',
})

githubHandover.form = githubHandoverForm

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::githubCloneAdvertisement
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:19
* @route '/integrations/github/clones/{import}/repository.git/info/refs'
*/
export const githubCloneAdvertisement = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: githubCloneAdvertisement.url(args, options),
    method: 'get',
})

githubCloneAdvertisement.definition = {
    methods: ["get","head"],
    url: '/integrations/github/clones/{import}/repository.git/info/refs',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::githubCloneAdvertisement
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:19
* @route '/integrations/github/clones/{import}/repository.git/info/refs'
*/
githubCloneAdvertisement.url = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { import: args }
    }

    if (Array.isArray(args)) {
        args = {
            import: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        import: args.import,
    }

    return githubCloneAdvertisement.definition.url
            .replace('{import}', parsedArgs.import.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::githubCloneAdvertisement
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:19
* @route '/integrations/github/clones/{import}/repository.git/info/refs'
*/
githubCloneAdvertisement.get = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: githubCloneAdvertisement.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::githubCloneAdvertisement
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:19
* @route '/integrations/github/clones/{import}/repository.git/info/refs'
*/
githubCloneAdvertisement.head = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: githubCloneAdvertisement.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::githubCloneAdvertisement
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:19
* @route '/integrations/github/clones/{import}/repository.git/info/refs'
*/
const githubCloneAdvertisementForm = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: githubCloneAdvertisement.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::githubCloneAdvertisement
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:19
* @route '/integrations/github/clones/{import}/repository.git/info/refs'
*/
githubCloneAdvertisementForm.get = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: githubCloneAdvertisement.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::githubCloneAdvertisement
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:19
* @route '/integrations/github/clones/{import}/repository.git/info/refs'
*/
githubCloneAdvertisementForm.head = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: githubCloneAdvertisement.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

githubCloneAdvertisement.form = githubCloneAdvertisementForm

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::githubClonePack
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:24
* @route '/integrations/github/clones/{import}/repository.git/git-upload-pack'
*/
export const githubClonePack = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubClonePack.url(args, options),
    method: 'post',
})

githubClonePack.definition = {
    methods: ["post"],
    url: '/integrations/github/clones/{import}/repository.git/git-upload-pack',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::githubClonePack
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:24
* @route '/integrations/github/clones/{import}/repository.git/git-upload-pack'
*/
githubClonePack.url = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { import: args }
    }

    if (Array.isArray(args)) {
        args = {
            import: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        import: args.import,
    }

    return githubClonePack.definition.url
            .replace('{import}', parsedArgs.import.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::githubClonePack
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:24
* @route '/integrations/github/clones/{import}/repository.git/git-upload-pack'
*/
githubClonePack.post = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: githubClonePack.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::githubClonePack
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:24
* @route '/integrations/github/clones/{import}/repository.git/git-upload-pack'
*/
const githubClonePackForm = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubClonePack.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\GithubCloneRelayController::githubClonePack
* @see domain/Integrations/src/Http/Controllers/GithubCloneRelayController.php:24
* @route '/integrations/github/clones/{import}/repository.git/git-upload-pack'
*/
githubClonePackForm.post = (args: { import: string | number } | [importParam: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: githubClonePack.url(args, options),
    method: 'post',
})

githubClonePack.form = githubClonePackForm

const integrations = {
    list: Object.assign(list, list),
    integration: Object.assign(integration, integration),
    githubToken: Object.assign(githubToken, githubToken),
    githubLocalCli: Object.assign(githubLocalCli, githubLocalCli),
    githubSignIn: Object.assign(githubSignIn, githubSignIn),
    githubSignInPoll: Object.assign(githubSignInPoll, githubSignInPoll),
    githubSignInCancel: Object.assign(githubSignInCancel, githubSignInCancel),
    githubHandovers: Object.assign(githubHandovers, githubHandovers),
    githubImports: Object.assign(githubImports, githubImports),
    githubCancelImport: Object.assign(githubCancelImport, githubCancelImport),
    githubDisconnect: Object.assign(githubDisconnect, githubDisconnect),
    githubHandoverScript: Object.assign(githubHandoverScript, githubHandoverScript),
    githubHandover: Object.assign(githubHandover, githubHandover),
    githubCloneAdvertisement: Object.assign(githubCloneAdvertisement, githubCloneAdvertisement),
    githubClonePack: Object.assign(githubClonePack, githubClonePack),
}

export default integrations