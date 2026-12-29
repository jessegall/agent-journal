import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults, validateParameters } from './../../../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\ShowStillScreenController::__invoke
* @route '/artifact-screens/{screen?}'
*/
const ShowStillScreenController = (args?: { screen?: string | number } | [screen: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowStillScreenController.url(args, options),
    method: 'get',
})

ShowStillScreenController.definition = {
    methods: ["get","head"],
    url: '/artifact-screens/{screen?}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Artifacts\Http\Controllers\ShowStillScreenController::__invoke
* @route '/artifact-screens/{screen?}'
*/
ShowStillScreenController.url = (args?: { screen?: string | number } | [screen: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { screen: args }
    }

    if (Array.isArray(args)) {
        args = {
            screen: args[0],
        }
    }

    args = applyUrlDefaults(args)

    validateParameters(args, [
        "screen",
    ])

    const parsedArgs = {
        screen: args?.screen,
    }

    return ShowStillScreenController.definition.url
            .replace('{screen?}', parsedArgs.screen?.toString() ?? '')
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\ShowStillScreenController::__invoke
* @route '/artifact-screens/{screen?}'
*/
ShowStillScreenController.get = (args?: { screen?: string | number } | [screen: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowStillScreenController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Artifacts\Http\Controllers\ShowStillScreenController::__invoke
* @route '/artifact-screens/{screen?}'
*/
ShowStillScreenController.head = (args?: { screen?: string | number } | [screen: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowStillScreenController.url(args, options),
    method: 'head',
})

export default ShowStillScreenController