import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\AskToPlayController::__invoke
* @route '/artifacts/{artifact}/play'
*/
const AskToPlayController = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AskToPlayController.url(args, options),
    method: 'post',
})

AskToPlayController.definition = {
    methods: ["post"],
    url: '/artifacts/{artifact}/play',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Artifacts\Http\Controllers\AskToPlayController::__invoke
* @route '/artifacts/{artifact}/play'
*/
AskToPlayController.url = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return AskToPlayController.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\AskToPlayController::__invoke
* @route '/artifacts/{artifact}/play'
*/
AskToPlayController.post = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AskToPlayController.url(args, options),
    method: 'post',
})

export default AskToPlayController