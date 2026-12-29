import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\RequestExtensionInstallController::__invoke
* @route '/settings/extensions/versions/{version}/install'
*/
const RequestExtensionInstallController = (args: { version: string | number } | [version: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestExtensionInstallController.url(args, options),
    method: 'post',
})

RequestExtensionInstallController.definition = {
    methods: ["post"],
    url: '/settings/extensions/versions/{version}/install',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\RequestExtensionInstallController::__invoke
* @route '/settings/extensions/versions/{version}/install'
*/
RequestExtensionInstallController.url = (args: { version: string | number } | [version: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { version: args }
    }

    if (Array.isArray(args)) {
        args = {
            version: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        version: args.version,
    }

    return RequestExtensionInstallController.definition.url
            .replace('{version}', parsedArgs.version.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\RequestExtensionInstallController::__invoke
* @route '/settings/extensions/versions/{version}/install'
*/
RequestExtensionInstallController.post = (args: { version: string | number } | [version: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestExtensionInstallController.url(args, options),
    method: 'post',
})

export default RequestExtensionInstallController