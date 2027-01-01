import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\PreviewReleaseController::__invoke
* @route '/artifacts/{artifact}/releases/preview'
*/
const PreviewReleaseController = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PreviewReleaseController.url(args, options),
    method: 'post',
})

PreviewReleaseController.definition = {
    methods: ["post"],
    url: '/artifacts/{artifact}/releases/preview',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Artifacts\Http\Controllers\PreviewReleaseController::__invoke
* @route '/artifacts/{artifact}/releases/preview'
*/
PreviewReleaseController.url = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return PreviewReleaseController.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\PreviewReleaseController::__invoke
* @route '/artifacts/{artifact}/releases/preview'
*/
PreviewReleaseController.post = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PreviewReleaseController.url(args, options),
    method: 'post',
})

export default PreviewReleaseController