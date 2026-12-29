import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\RelabelReleaseController::__invoke
* @route '/artifacts/{artifact}/releases/{release}/labels'
*/
const RelabelReleaseController = (args: { artifact: string | number, release: string | number } | [artifact: string | number, release: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RelabelReleaseController.url(args, options),
    method: 'post',
})

RelabelReleaseController.definition = {
    methods: ["post"],
    url: '/artifacts/{artifact}/releases/{release}/labels',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Artifacts\Http\Controllers\RelabelReleaseController::__invoke
* @route '/artifacts/{artifact}/releases/{release}/labels'
*/
RelabelReleaseController.url = (args: { artifact: string | number, release: string | number } | [artifact: string | number, release: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            artifact: args[0],
            release: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        artifact: args.artifact,
        release: args.release,
    }

    return RelabelReleaseController.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace('{release}', parsedArgs.release.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\RelabelReleaseController::__invoke
* @route '/artifacts/{artifact}/releases/{release}/labels'
*/
RelabelReleaseController.post = (args: { artifact: string | number, release: string | number } | [artifact: string | number, release: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RelabelReleaseController.url(args, options),
    method: 'post',
})

export default RelabelReleaseController