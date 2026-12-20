import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults, validateParameters } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ReadServiceController::__invoke
* @route '/integrations/services/{source}/read/{integration?}'
*/
const ReadServiceController = (args: { source: string | number, integration?: string | number } | [source: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReadServiceController.url(args, options),
    method: 'post',
})

ReadServiceController.definition = {
    methods: ["post"],
    url: '/integrations/services/{source}/read/{integration?}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ReadServiceController::__invoke
* @route '/integrations/services/{source}/read/{integration?}'
*/
ReadServiceController.url = (args: { source: string | number, integration?: string | number } | [source: string | number, integration: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            source: args[0],
            integration: args[1],
        }
    }

    args = applyUrlDefaults(args)

    validateParameters(args, [
        "integration",
    ])

    const parsedArgs = {
        source: args.source,
        integration: args.integration,
    }

    return ReadServiceController.definition.url
            .replace('{source}', parsedArgs.source.toString())
            .replace('{integration?}', parsedArgs.integration?.toString() ?? '')
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ReadServiceController::__invoke
* @route '/integrations/services/{source}/read/{integration?}'
*/
ReadServiceController.post = (args: { source: string | number, integration?: string | number } | [source: string | number, integration: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReadServiceController.url(args, options),
    method: 'post',
})

export default ReadServiceController