import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Integrations\Http\Controllers\ReadProposedServiceController::__invoke
* @route '/integrations/services/{draft}/read-proposed'
*/
const ReadProposedServiceController = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReadProposedServiceController.url(args, options),
    method: 'post',
})

ReadProposedServiceController.definition = {
    methods: ["post"],
    url: '/integrations/services/{draft}/read-proposed',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Integrations\Http\Controllers\ReadProposedServiceController::__invoke
* @route '/integrations/services/{draft}/read-proposed'
*/
ReadProposedServiceController.url = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ReadProposedServiceController.definition.url
            .replace('{draft}', parsedArgs.draft.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Integrations\Http\Controllers\ReadProposedServiceController::__invoke
* @route '/integrations/services/{draft}/read-proposed'
*/
ReadProposedServiceController.post = (args: { draft: string | number } | [draft: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReadProposedServiceController.url(args, options),
    method: 'post',
})

export default ReadProposedServiceController