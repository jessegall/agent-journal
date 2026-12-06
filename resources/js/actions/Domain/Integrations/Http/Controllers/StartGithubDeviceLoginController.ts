import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\StartGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/StartGithubDeviceLoginController.php:12
* @route '/integrations/github/sign-in'
*/
const StartGithubDeviceLoginController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartGithubDeviceLoginController.url(options),
    method: 'post',
})

StartGithubDeviceLoginController.definition = {
    methods: ["post"],
    url: '/integrations/github/sign-in',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\StartGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/StartGithubDeviceLoginController.php:12
* @route '/integrations/github/sign-in'
*/
StartGithubDeviceLoginController.url = (options?: RouteQueryOptions) => {
    return StartGithubDeviceLoginController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\StartGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/StartGithubDeviceLoginController.php:12
* @route '/integrations/github/sign-in'
*/
StartGithubDeviceLoginController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartGithubDeviceLoginController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\StartGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/StartGithubDeviceLoginController.php:12
* @route '/integrations/github/sign-in'
*/
const StartGithubDeviceLoginControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartGithubDeviceLoginController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\StartGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/StartGithubDeviceLoginController.php:12
* @route '/integrations/github/sign-in'
*/
StartGithubDeviceLoginControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartGithubDeviceLoginController.url(options),
    method: 'post',
})

StartGithubDeviceLoginController.form = StartGithubDeviceLoginControllerForm

export default StartGithubDeviceLoginController