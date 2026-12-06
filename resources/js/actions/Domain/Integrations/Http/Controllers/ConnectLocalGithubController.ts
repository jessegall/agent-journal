import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ConnectLocalGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectLocalGithubController.php:18
* @route '/integrations/github/local-cli'
*/
const ConnectLocalGithubController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConnectLocalGithubController.url(options),
    method: 'post',
})

ConnectLocalGithubController.definition = {
    methods: ["post"],
    url: '/integrations/github/local-cli',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ConnectLocalGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectLocalGithubController.php:18
* @route '/integrations/github/local-cli'
*/
ConnectLocalGithubController.url = (options?: RouteQueryOptions) => {
    return ConnectLocalGithubController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ConnectLocalGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectLocalGithubController.php:18
* @route '/integrations/github/local-cli'
*/
ConnectLocalGithubController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ConnectLocalGithubController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ConnectLocalGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectLocalGithubController.php:18
* @route '/integrations/github/local-cli'
*/
const ConnectLocalGithubControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConnectLocalGithubController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\ConnectLocalGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/ConnectLocalGithubController.php:18
* @route '/integrations/github/local-cli'
*/
ConnectLocalGithubControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ConnectLocalGithubController.url(options),
    method: 'post',
})

ConnectLocalGithubController.form = ConnectLocalGithubControllerForm

export default ConnectLocalGithubController