import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\RequestExtensionUninstallController::__invoke
* @route '/settings/extensions/{extension}/uninstall'
*/
const RequestExtensionUninstallController = (args: { extension: string | number } | [extension: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestExtensionUninstallController.url(args, options),
    method: 'post',
})

RequestExtensionUninstallController.definition = {
    methods: ["post"],
    url: '/settings/extensions/{extension}/uninstall',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\RequestExtensionUninstallController::__invoke
* @route '/settings/extensions/{extension}/uninstall'
*/
RequestExtensionUninstallController.url = (args: { extension: string | number } | [extension: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { extension: args }
    }

    if (Array.isArray(args)) {
        args = {
            extension: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        extension: args.extension,
    }

    return RequestExtensionUninstallController.definition.url
            .replace('{extension}', parsedArgs.extension.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\RequestExtensionUninstallController::__invoke
* @route '/settings/extensions/{extension}/uninstall'
*/
RequestExtensionUninstallController.post = (args: { extension: string | number } | [extension: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestExtensionUninstallController.url(args, options),
    method: 'post',
})

export default RequestExtensionUninstallController