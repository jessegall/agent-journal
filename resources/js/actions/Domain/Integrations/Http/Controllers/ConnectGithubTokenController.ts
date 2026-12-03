import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenController.php:36
* @route '/integrations/github/token'
*/
const ConnectGithubTokenController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConnectGithubTokenController.url(options),
    method: 'post',
})

ConnectGithubTokenController.definition = {
    methods: ["post"],
    url: '/integrations/github/token',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenController.php:36
* @route '/integrations/github/token'
*/
ConnectGithubTokenController.url = (options?: RouteQueryOptions) => {
    return ConnectGithubTokenController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenController.php:36
* @route '/integrations/github/token'
*/
ConnectGithubTokenController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConnectGithubTokenController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenController.php:36
* @route '/integrations/github/token'
*/
const ConnectGithubTokenControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConnectGithubTokenController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ConnectGithubTokenController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectGithubTokenController.php:36
* @route '/integrations/github/token'
*/
ConnectGithubTokenControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConnectGithubTokenController.url(options),
    method: 'post',
})

ConnectGithubTokenController.form = ConnectGithubTokenControllerForm

export default ConnectGithubTokenController