import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\CheckGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/CheckGithubDeviceLoginController.php:18
* @route '/integrations/github/sign-in/check'
*/
const CheckGithubDeviceLoginController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CheckGithubDeviceLoginController.url(options),
    method: 'post',
})

CheckGithubDeviceLoginController.definition = {
    methods: ["post"],
    url: '/integrations/github/sign-in/check',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\CheckGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/CheckGithubDeviceLoginController.php:18
* @route '/integrations/github/sign-in/check'
*/
CheckGithubDeviceLoginController.url = (options?: RouteQueryOptions) => {
    return CheckGithubDeviceLoginController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\CheckGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/CheckGithubDeviceLoginController.php:18
* @route '/integrations/github/sign-in/check'
*/
CheckGithubDeviceLoginController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CheckGithubDeviceLoginController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\CheckGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/CheckGithubDeviceLoginController.php:18
* @route '/integrations/github/sign-in/check'
*/
const CheckGithubDeviceLoginControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CheckGithubDeviceLoginController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\CheckGithubDeviceLoginController::__invoke
* @see domain/Integrations/src/Http/Controllers/CheckGithubDeviceLoginController.php:18
* @route '/integrations/github/sign-in/check'
*/
CheckGithubDeviceLoginControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CheckGithubDeviceLoginController.url(options),
    method: 'post',
})

CheckGithubDeviceLoginController.form = CheckGithubDeviceLoginControllerForm

export default CheckGithubDeviceLoginController