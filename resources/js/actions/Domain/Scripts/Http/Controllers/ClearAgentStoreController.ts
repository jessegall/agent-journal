import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\ClearAgentStoreController::__invoke
* @route '/agents/{agent}/store/clear'
*/
const ClearAgentStoreController = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ClearAgentStoreController.url(args, options),
    method: 'post',
})

ClearAgentStoreController.definition = {
    methods: ["post"],
    url: '/agents/{agent}/store/clear',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\ClearAgentStoreController::__invoke
* @route '/agents/{agent}/store/clear'
*/
ClearAgentStoreController.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { agent: args }
    }

    if (Array.isArray(args)) {
        args = {
            agent: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        agent: args.agent,
    }

    return ClearAgentStoreController.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\ClearAgentStoreController::__invoke
* @route '/agents/{agent}/store/clear'
*/
ClearAgentStoreController.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ClearAgentStoreController.url(args, options),
    method: 'post',
})

export default ClearAgentStoreController