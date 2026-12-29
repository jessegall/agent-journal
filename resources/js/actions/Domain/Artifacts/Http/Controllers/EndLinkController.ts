import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\EndLinkController::__invoke
* @route '/artifacts/{artifact}/links/end'
*/
const EndLinkController = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: EndLinkController.url(args, options),
    method: 'post',
})

EndLinkController.definition = {
    methods: ["post"],
    url: '/artifacts/{artifact}/links/end',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Artifacts\Http\Controllers\EndLinkController::__invoke
* @route '/artifacts/{artifact}/links/end'
*/
EndLinkController.url = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return EndLinkController.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\EndLinkController::__invoke
* @route '/artifacts/{artifact}/links/end'
*/
EndLinkController.post = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: EndLinkController.url(args, options),
    method: 'post',
})

export default EndLinkController