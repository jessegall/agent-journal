import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\ShowReleaseFileController::__invoke
* @route '/artifacts/{artifact}/releases/{release}/screens/{position}/file'
*/
const ShowReleaseFileController = (args: { artifact: string | number, release: string | number, position: string | number } | [artifact: string | number, release: string | number, position: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowReleaseFileController.url(args, options),
    method: 'get',
})

ShowReleaseFileController.definition = {
    methods: ["get","head"],
    url: '/artifacts/{artifact}/releases/{release}/screens/{position}/file',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Artifacts\Http\Controllers\ShowReleaseFileController::__invoke
* @route '/artifacts/{artifact}/releases/{release}/screens/{position}/file'
*/
ShowReleaseFileController.url = (args: { artifact: string | number, release: string | number, position: string | number } | [artifact: string | number, release: string | number, position: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            artifact: args[0],
            release: args[1],
            position: args[2],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        artifact: args.artifact,
        release: args.release,
        position: args.position,
    }

    return ShowReleaseFileController.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace('{release}', parsedArgs.release.toString())
            .replace('{position}', parsedArgs.position.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\ShowReleaseFileController::__invoke
* @route '/artifacts/{artifact}/releases/{release}/screens/{position}/file'
*/
ShowReleaseFileController.get = (args: { artifact: string | number, release: string | number, position: string | number } | [artifact: string | number, release: string | number, position: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowReleaseFileController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Artifacts\Http\Controllers\ShowReleaseFileController::__invoke
* @route '/artifacts/{artifact}/releases/{release}/screens/{position}/file'
*/
ShowReleaseFileController.head = (args: { artifact: string | number, release: string | number, position: string | number } | [artifact: string | number, release: string | number, position: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowReleaseFileController.url(args, options),
    method: 'head',
})

export default ShowReleaseFileController