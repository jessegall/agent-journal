import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\PollGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/PollGithubDeviceLoginController.php:22
* @route '/integrations/github/sign-in/poll'
*/
const PollGithubDeviceLoginController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PollGithubDeviceLoginController.url(options),
    method: 'post',
})

PollGithubDeviceLoginController.definition = {
    methods: ["post"],
    url: '/integrations/github/sign-in/poll',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\PollGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/PollGithubDeviceLoginController.php:22
* @route '/integrations/github/sign-in/poll'
*/
PollGithubDeviceLoginController.url = (options?: RouteQueryOptions) => {
    return PollGithubDeviceLoginController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\PollGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/PollGithubDeviceLoginController.php:22
* @route '/integrations/github/sign-in/poll'
*/
PollGithubDeviceLoginController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PollGithubDeviceLoginController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\PollGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/PollGithubDeviceLoginController.php:22
* @route '/integrations/github/sign-in/poll'
*/
const PollGithubDeviceLoginControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: PollGithubDeviceLoginController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\PollGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/PollGithubDeviceLoginController.php:22
* @route '/integrations/github/sign-in/poll'
*/
PollGithubDeviceLoginControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: PollGithubDeviceLoginController.url(options),
    method: 'post',
})

PollGithubDeviceLoginController.form = PollGithubDeviceLoginControllerForm

export default PollGithubDeviceLoginController