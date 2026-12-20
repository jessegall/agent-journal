import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\SaveServiceController::__invoke
* @route '/integrations/services/{draft}/save'
*/
const SaveServiceController = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveServiceController.url(args, options),
    method: 'post',
})

SaveServiceController.definition = {
    methods: ["post"],
    url: '/integrations/services/{draft}/save',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\SaveServiceController::__invoke
* @route '/integrations/services/{draft}/save'
*/
SaveServiceController.url = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { draft: args }
    }

    if (Array.isArray(args)) {
        args = {
            draft: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        draft: args.draft,
    }

    return SaveServiceController.definition.url
            .replace('{draft}', parsedArgs.draft.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\SaveServiceController::__invoke
* @route '/integrations/services/{draft}/save'
*/
SaveServiceController.post = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveServiceController.url(args, options),
    method: 'post',
})

export default SaveServiceController