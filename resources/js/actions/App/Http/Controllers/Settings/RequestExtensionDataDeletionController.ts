import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Settings\RequestExtensionDataDeletionController::__invoke
* @route '/settings/extensions/{extension}/delete-data'
*/
const RequestExtensionDataDeletionController = (args: { extension: string | number } | [extension: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestExtensionDataDeletionController.url(args, options),
    method: 'post',
})

RequestExtensionDataDeletionController.definition = {
    methods: ["post"],
    url: '/settings/extensions/{extension}/delete-data',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Settings\RequestExtensionDataDeletionController::__invoke
* @route '/settings/extensions/{extension}/delete-data'
*/
RequestExtensionDataDeletionController.url = (args: { extension: string | number } | [extension: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RequestExtensionDataDeletionController.definition.url
            .replace('{extension}', parsedArgs.extension.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Settings\RequestExtensionDataDeletionController::__invoke
* @route '/settings/extensions/{extension}/delete-data'
*/
RequestExtensionDataDeletionController.post = (args: { extension: string | number } | [extension: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestExtensionDataDeletionController.url(args, options),
    method: 'post',
})

export default RequestExtensionDataDeletionController