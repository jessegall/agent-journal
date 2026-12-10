import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubDeviceLoginController.php:19
* @route '/integrations/github/sign-in/cancel'
*/
const CancelGithubDeviceLoginController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelGithubDeviceLoginController.url(options),
    method: 'post',
})

CancelGithubDeviceLoginController.definition = {
    methods: ["post"],
    url: '/integrations/github/sign-in/cancel',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubDeviceLoginController.php:19
* @route '/integrations/github/sign-in/cancel'
*/
CancelGithubDeviceLoginController.url = (options?: RouteQueryOptions) => {
    return CancelGithubDeviceLoginController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubDeviceLoginController.php:19
* @route '/integrations/github/sign-in/cancel'
*/
CancelGithubDeviceLoginController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CancelGithubDeviceLoginController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubDeviceLoginController.php:19
* @route '/integrations/github/sign-in/cancel'
*/
const CancelGithubDeviceLoginControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelGithubDeviceLoginController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\CancelGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/CancelGithubDeviceLoginController.php:19
* @route '/integrations/github/sign-in/cancel'
*/
CancelGithubDeviceLoginControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CancelGithubDeviceLoginController.url(options),
    method: 'post',
})

CancelGithubDeviceLoginController.form = CancelGithubDeviceLoginControllerForm

export default CancelGithubDeviceLoginController