import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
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

export default ConnectGithubTokenSetupController