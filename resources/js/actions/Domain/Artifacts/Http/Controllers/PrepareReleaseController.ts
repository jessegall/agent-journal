import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\PrepareReleaseController::__invoke
* @route '/artifacts/{artifact}/releases'
*/
const PrepareReleaseController = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PrepareReleaseController.url(args, options),
    method: 'post',
})

PrepareReleaseController.definition = {
    methods: ["post"],
    url: '/artifacts/{artifact}/releases',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Artifacts\Http\Controllers\PrepareReleaseController::__invoke
* @route '/artifacts/{artifact}/releases'
*/
PrepareReleaseController.url = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { artifact: args }
    }

    if (Array.isArray(args)) {
        args = {
            artifact: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        artifact: args.artifact,
    }

    return PrepareReleaseController.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\PrepareReleaseController::__invoke
* @route '/artifacts/{artifact}/releases'
*/
PrepareReleaseController.post = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PrepareReleaseController.url(args, options),
    method: 'post',
})

export default PrepareReleaseController