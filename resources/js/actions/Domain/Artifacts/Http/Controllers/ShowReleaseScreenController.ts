import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\ShowReleaseScreenController::__invoke
* @route '/artifact-screens/releases/{release}/{position}'
*/
const ShowReleaseScreenController = (args: { release: string | number, position: string | number } | [release: string | number, position: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowReleaseScreenController.url(args, options),
    method: 'get',
})

ShowReleaseScreenController.definition = {
    methods: ["get","head"],
    url: '/artifact-screens/releases/{release}/{position}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Artifacts\Http\Controllers\ShowReleaseScreenController::__invoke
* @route '/artifact-screens/releases/{release}/{position}'
*/
ShowReleaseScreenController.url = (args: { release: string | number, position: string | number } | [release: string | number, position: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            release: args[0],
            position: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        release: args.release,
        position: args.position,
    }

    return ShowReleaseScreenController.definition.url
            .replace('{release}', parsedArgs.release.toString())
            .replace('{position}', parsedArgs.position.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\ShowReleaseScreenController::__invoke
* @route '/artifact-screens/releases/{release}/{position}'
*/
ShowReleaseScreenController.get = (args: { release: string | number, position: string | number } | [release: string | number, position: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowReleaseScreenController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Artifacts\Http\Controllers\ShowReleaseScreenController::__invoke
* @route '/artifact-screens/releases/{release}/{position}'
*/
ShowReleaseScreenController.head = (args: { release: string | number, position: string | number } | [release: string | number, position: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowReleaseScreenController.url(args, options),
    method: 'head',
})

export default ShowReleaseScreenController