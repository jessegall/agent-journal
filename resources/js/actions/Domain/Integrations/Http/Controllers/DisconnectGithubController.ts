import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\DisconnectGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/DisconnectGithubController.php:19
* @route '/integrations/github/disconnect'
*/
const DisconnectGithubController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DisconnectGithubController.url(options),
    method: 'post',
})

DisconnectGithubController.definition = {
    methods: ["post"],
    url: '/integrations/github/disconnect',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\DisconnectGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/DisconnectGithubController.php:19
* @route '/integrations/github/disconnect'
*/
DisconnectGithubController.url = (options?: RouteQueryOptions) => {
    return DisconnectGithubController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\DisconnectGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/DisconnectGithubController.php:19
* @route '/integrations/github/disconnect'
*/
DisconnectGithubController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DisconnectGithubController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\DisconnectGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/DisconnectGithubController.php:19
* @route '/integrations/github/disconnect'
*/
const DisconnectGithubControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DisconnectGithubController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\DisconnectGithubController::__invoke
* @see domain/Integrations/src/Http/Controllers/DisconnectGithubController.php:19
* @route '/integrations/github/disconnect'
*/
DisconnectGithubControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DisconnectGithubController.url(options),
    method: 'post',
})

DisconnectGithubController.form = DisconnectGithubControllerForm

export default DisconnectGithubController