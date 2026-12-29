import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\DownloadArtifactController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/download'
*/
const DownloadArtifactController = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: DownloadArtifactController.url(args, options),
    method: 'get',
})

DownloadArtifactController.definition = {
    methods: ["get","head"],
    url: '/artifacts/{artifact}/versions/{version}/download',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Artifacts\Http\Controllers\DownloadArtifactController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/download'
*/
DownloadArtifactController.url = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions) => {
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

    return DownloadArtifactController.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace('{version}', parsedArgs.version.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\DownloadArtifactController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/download'
*/
DownloadArtifactController.get = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: DownloadArtifactController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Artifacts\Http\Controllers\DownloadArtifactController::__invoke
* @route '/artifacts/{artifact}/versions/{version}/download'
*/
DownloadArtifactController.head = (args: { artifact: string | number, version: string | number } | [artifact: string | number, version: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: DownloadArtifactController.url(args, options),
    method: 'head',
})

export default DownloadArtifactController