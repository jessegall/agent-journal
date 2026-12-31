import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\ShowLinkController::__invoke
* @route '/artifacts/{artifact}/links/show'
*/
const ShowLinkController = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowLinkController.url(args, options),
    method: 'post',
})

ShowLinkController.definition = {
    methods: ["post"],
    url: '/artifacts/{artifact}/links/show',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Artifacts\Http\Controllers\ShowLinkController::__invoke
* @route '/artifacts/{artifact}/links/show'
*/
ShowLinkController.url = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ShowLinkController.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\ShowLinkController::__invoke
* @route '/artifacts/{artifact}/links/show'
*/
ShowLinkController.post = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ShowLinkController.url(args, options),
    method: 'post',
})

export default ShowLinkController