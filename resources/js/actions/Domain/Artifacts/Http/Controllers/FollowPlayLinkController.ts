import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\FollowPlayLinkController::__invoke
* @route '/artifacts/{artifact}/play/follow'
*/
const FollowPlayLinkController = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: FollowPlayLinkController.url(args, options),
    method: 'post',
})

FollowPlayLinkController.definition = {
    methods: ["post"],
    url: '/artifacts/{artifact}/play/follow',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Artifacts\Http\Controllers\FollowPlayLinkController::__invoke
* @route '/artifacts/{artifact}/play/follow'
*/
FollowPlayLinkController.url = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return FollowPlayLinkController.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\FollowPlayLinkController::__invoke
* @route '/artifacts/{artifact}/play/follow'
*/
FollowPlayLinkController.post = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: FollowPlayLinkController.url(args, options),
    method: 'post',
})

export default FollowPlayLinkController