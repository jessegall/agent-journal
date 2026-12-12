import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/UpdateIntegrationAccountController.php:28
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
* @see domain/Integrations/src/Http/Controllers/UpdateIntegrationAccountController.php:28
* @route '/integrations/github/connect'
*/
UpdateIntegrationAccountController.url = (options?: RouteQueryOptions) => {
    return UpdateIntegrationAccountController.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\UpdateIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/UpdateIntegrationAccountController.php:28
* @route '/integrations/github/connect'
*/
UpdateIntegrationAccountController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateIntegrationAccountController.url(options),
    method: 'post',
})

export default UpdateIntegrationAccountController