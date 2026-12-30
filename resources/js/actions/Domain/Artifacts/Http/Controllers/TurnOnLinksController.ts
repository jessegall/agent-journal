import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\TurnOnLinksController::__invoke
* @route '/artifacts/{artifact}/links/turn-on'
*/
const TurnOnLinksController = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TurnOnLinksController.url(args, options),
    method: 'post',
})

TurnOnLinksController.definition = {
    methods: ["post"],
    url: '/artifacts/{artifact}/links/turn-on',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Artifacts\Http\Controllers\TurnOnLinksController::__invoke
* @route '/artifacts/{artifact}/links/turn-on'
*/
TurnOnLinksController.url = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return TurnOnLinksController.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\TurnOnLinksController::__invoke
* @route '/artifacts/{artifact}/links/turn-on'
*/
TurnOnLinksController.post = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TurnOnLinksController.url(args, options),
    method: 'post',
})

export default TurnOnLinksController