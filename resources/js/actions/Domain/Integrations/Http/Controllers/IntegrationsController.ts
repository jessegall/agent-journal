import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations'
*/
const IntegrationsControllercd5d4833a70af27fab980be503914f72 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: IntegrationsControllercd5d4833a70af27fab980be503914f72.url(options),
    method: 'get',
})

IntegrationsControllercd5d4833a70af27fab980be503914f72.definition = {
    methods: ["get","head"],
    url: '/integrations',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations'
*/
IntegrationsControllercd5d4833a70af27fab980be503914f72.url = (options?: RouteQueryOptions) => {
    return IntegrationsControllercd5d4833a70af27fab980be503914f72.definition.url + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations'
*/
IntegrationsControllercd5d4833a70af27fab980be503914f72.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: IntegrationsControllercd5d4833a70af27fab980be503914f72.url(options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations'
*/
IntegrationsControllercd5d4833a70af27fab980be503914f72.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: IntegrationsControllercd5d4833a70af27fab980be503914f72.url(options),
    method: 'head',
})

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations'
*/
const IntegrationsControllercd5d4833a70af27fab980be503914f72Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: IntegrationsControllercd5d4833a70af27fab980be503914f72.url(options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations'
*/
IntegrationsControllercd5d4833a70af27fab980be503914f72Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: IntegrationsControllercd5d4833a70af27fab980be503914f72.url(options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations'
*/
IntegrationsControllercd5d4833a70af27fab980be503914f72Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: IntegrationsControllercd5d4833a70af27fab980be503914f72.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

IntegrationsControllercd5d4833a70af27fab980be503914f72.form = IntegrationsControllercd5d4833a70af27fab980be503914f72Form
/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations/{integration}'
*/
const IntegrationsControllerb8747c9ce612cefc7609a1ef6061afe1 = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: IntegrationsControllerb8747c9ce612cefc7609a1ef6061afe1.url(args, options),
    method: 'get',
})

IntegrationsControllerb8747c9ce612cefc7609a1ef6061afe1.definition = {
    methods: ["get","head"],
    url: '/integrations/{integration}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations/{integration}'
*/
IntegrationsControllerb8747c9ce612cefc7609a1ef6061afe1.url = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return IntegrationsControllerb8747c9ce612cefc7609a1ef6061afe1.definition.url
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations/{integration}'
*/
IntegrationsControllerb8747c9ce612cefc7609a1ef6061afe1.get = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: IntegrationsControllerb8747c9ce612cefc7609a1ef6061afe1.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations/{integration}'
*/
IntegrationsControllerb8747c9ce612cefc7609a1ef6061afe1.head = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: IntegrationsControllerb8747c9ce612cefc7609a1ef6061afe1.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations/{integration}'
*/
const IntegrationsControllerb8747c9ce612cefc7609a1ef6061afe1Form = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: IntegrationsControllerb8747c9ce612cefc7609a1ef6061afe1.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations/{integration}'
*/
IntegrationsControllerb8747c9ce612cefc7609a1ef6061afe1Form.get = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: IntegrationsControllerb8747c9ce612cefc7609a1ef6061afe1.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Integrations\Http\Controllers\IntegrationsController::__invoke
* @see domain/Integrations/src/Http/Controllers/IntegrationsController.php:16
* @route '/integrations/{integration}'
*/
IntegrationsControllerb8747c9ce612cefc7609a1ef6061afe1Form.head = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: IntegrationsControllerb8747c9ce612cefc7609a1ef6061afe1.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

IntegrationsControllerb8747c9ce612cefc7609a1ef6061afe1.form = IntegrationsControllerb8747c9ce612cefc7609a1ef6061afe1Form

/**
* Multiple routes resolve to \Domain\Integrations\Http\Controllers\IntegrationsController::IntegrationsController, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `IntegrationsController['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
const IntegrationsController = {
    '/integrations': IntegrationsControllercd5d4833a70af27fab980be503914f72,
    '/integrations/{integration}': IntegrationsControllerb8747c9ce612cefc7609a1ef6061afe1,
}

export default IntegrationsController