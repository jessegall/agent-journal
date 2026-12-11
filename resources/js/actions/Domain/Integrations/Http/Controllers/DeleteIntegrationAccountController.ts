import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\DeleteIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/DeleteIntegrationAccountController.php:27
* @route '/integrations/{integration}/remove'
*/
const DeleteIntegrationAccountController = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteIntegrationAccountController.url(args, options),
    method: 'post',
})

DeleteIntegrationAccountController.definition = {
    methods: ["post"],
    url: '/integrations/{integration}/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\DeleteIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/DeleteIntegrationAccountController.php:27
* @route '/integrations/{integration}/remove'
*/
DeleteIntegrationAccountController.url = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { integration: args }
    }

    if (Array.isArray(args)) {
        args = {
            integration: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        integration: args.integration,
    }

    return DeleteIntegrationAccountController.definition.url
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\DeleteIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/DeleteIntegrationAccountController.php:27
* @route '/integrations/{integration}/remove'
*/
DeleteIntegrationAccountController.post = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteIntegrationAccountController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\DeleteIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/DeleteIntegrationAccountController.php:27
* @route '/integrations/{integration}/remove'
*/
const DeleteIntegrationAccountControllerForm = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DeleteIntegrationAccountController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Integrations\Http\Controllers\DeleteIntegrationAccountController::__invoke
* @see domain/Integrations/src/Http/Controllers/DeleteIntegrationAccountController.php:27
* @route '/integrations/{integration}/remove'
*/
DeleteIntegrationAccountControllerForm.post = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DeleteIntegrationAccountController.url(args, options),
    method: 'post',
})

DeleteIntegrationAccountController.form = DeleteIntegrationAccountControllerForm

export default DeleteIntegrationAccountController