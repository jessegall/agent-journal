import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\OpenDomainSettingsController::__invoke
* @route '/settings/{domain}'
*/
const OpenDomainSettingsController = (args: { domain: string | number } | [domain: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenDomainSettingsController.url(args, options),
    method: 'get',
})

OpenDomainSettingsController.definition = {
    methods: ["get","head"],
    url: '/settings/{domain}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Settings\OpenDomainSettingsController::__invoke
* @route '/settings/{domain}'
*/
OpenDomainSettingsController.url = (args: { domain: string | number } | [domain: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { domain: args }
    }

    if (Array.isArray(args)) {
        args = {
            domain: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        domain: args.domain,
    }

    return OpenDomainSettingsController.definition.url
            .replace('{domain}', parsedArgs.domain.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\OpenDomainSettingsController::__invoke
* @route '/settings/{domain}'
*/
OpenDomainSettingsController.get = (args: { domain: string | number } | [domain: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenDomainSettingsController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Settings\OpenDomainSettingsController::__invoke
* @route '/settings/{domain}'
*/
OpenDomainSettingsController.head = (args: { domain: string | number } | [domain: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: OpenDomainSettingsController.url(args, options),
    method: 'head',
})

export default OpenDomainSettingsController