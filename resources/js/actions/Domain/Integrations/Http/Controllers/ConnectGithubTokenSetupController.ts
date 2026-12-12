import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenSetupController.php:37
* @route '/setup/github/account'
*/
const ConnectGithubTokenSetupController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConnectGithubTokenSetupController.url(options),
    method: 'post',
})

ConnectGithubTokenSetupController.definition = {
    methods: ["post"],
    url: '/setup/github/account',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenSetupController.php:37
* @route '/setup/github/account'
*/
ConnectGithubTokenSetupController.url = (options?: RouteQueryOptions) => {
    return ConnectGithubTokenSetupController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenSetupController.php:37
* @route '/setup/github/account'
*/
ConnectGithubTokenSetupController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConnectGithubTokenSetupController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenSetupController.php:37
* @route '/setup/github/account'
*/
const ConnectGithubTokenSetupControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConnectGithubTokenSetupController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenSetupController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenSetupController.php:37
* @route '/setup/github/account'
*/
ConnectGithubTokenSetupControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConnectGithubTokenSetupController.url(options),
    method: 'post',
})

ConnectGithubTokenSetupController.form = ConnectGithubTokenSetupControllerForm

export default ConnectGithubTokenSetupController