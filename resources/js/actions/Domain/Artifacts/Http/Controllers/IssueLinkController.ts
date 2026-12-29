import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\IssueLinkController::__invoke
* @route '/artifacts/{artifact}/links'
*/
const IssueLinkController = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: IssueLinkController.url(args, options),
    method: 'post',
})

IssueLinkController.definition = {
    methods: ["post"],
    url: '/artifacts/{artifact}/links',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Artifacts\Http\Controllers\IssueLinkController::__invoke
* @route '/artifacts/{artifact}/links'
*/
IssueLinkController.url = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return IssueLinkController.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\IssueLinkController::__invoke
* @route '/artifacts/{artifact}/links'
*/
IssueLinkController.post = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: IssueLinkController.url(args, options),
    method: 'post',
})

export default IssueLinkController