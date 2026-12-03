import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\HandOverGithubLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/HandOverGithubLoginController.php:33
* @route '/integrations/github/handover'
*/
const HandOverGithubLoginController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: HandOverGithubLoginController.url(options),
    method: 'post',
})

HandOverGithubLoginController.definition = {
    methods: ["post"],
    url: '/integrations/github/handover',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\HandOverGithubLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/HandOverGithubLoginController.php:33
* @route '/integrations/github/handover'
*/
HandOverGithubLoginController.url = (options?: RouteQueryOptions) => {
    return HandOverGithubLoginController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\HandOverGithubLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/HandOverGithubLoginController.php:33
* @route '/integrations/github/handover'
*/
HandOverGithubLoginController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: HandOverGithubLoginController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\HandOverGithubLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/HandOverGithubLoginController.php:33
* @route '/integrations/github/handover'
*/
const HandOverGithubLoginControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: HandOverGithubLoginController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\HandOverGithubLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/HandOverGithubLoginController.php:33
* @route '/integrations/github/handover'
*/
HandOverGithubLoginControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: HandOverGithubLoginController.url(options),
    method: 'post',
})

HandOverGithubLoginController.form = HandOverGithubLoginControllerForm

export default HandOverGithubLoginController