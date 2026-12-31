import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\OpenShareController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/share'
*/
const OpenShareController = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenShareController.url(args, options),
    method: 'get',
})

OpenShareController.definition = {
    methods: ["get","head"],
    url: '/artifacts/{artifact}/versions/{version}/share',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Artifacts\Http\Controllers\OpenShareController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/share'
*/
OpenShareController.url = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            artifact: args[0],
            version: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        artifact: args.artifact,
        version: args.version,
    }

    return OpenShareController.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace('{version}', parsedArgs.version.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\OpenShareController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/share'
*/
OpenShareController.get = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenShareController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Artifacts\Http\Controllers\OpenShareController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/share'
*/
OpenShareController.head = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: OpenShareController.url(args, options),
    method: 'head',
})

export default OpenShareController