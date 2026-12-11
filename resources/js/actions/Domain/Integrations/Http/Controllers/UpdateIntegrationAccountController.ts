import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/UpdateIntegrationAccountController.php:29
* @route '/integrations/github/connect'
*/
const UpdateIntegrationAccountController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateIntegrationAccountController.url(options),
    method: 'post',
})

UpdateIntegrationAccountController.definition = {
    methods: ["post"],
    url: '/integrations/github/connect',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/UpdateIntegrationAccountController.php:29
* @route '/integrations/github/connect'
*/
UpdateIntegrationAccountController.url = (options?: RouteQueryOptions) => {
    return UpdateIntegrationAccountController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/UpdateIntegrationAccountController.php:29
* @route '/integrations/github/connect'
*/
UpdateIntegrationAccountController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateIntegrationAccountController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/UpdateIntegrationAccountController.php:29
* @route '/integrations/github/connect'
*/
const UpdateIntegrationAccountControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateIntegrationAccountController.url(options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/UpdateIntegrationAccountController.php:29
* @route '/integrations/github/connect'
*/
UpdateIntegrationAccountControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateIntegrationAccountController.url(options),
    method: 'post',
})

UpdateIntegrationAccountController.form = UpdateIntegrationAccountControllerForm

export default UpdateIntegrationAccountController