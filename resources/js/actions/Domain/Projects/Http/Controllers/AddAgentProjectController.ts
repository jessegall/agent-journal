import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\AddAgentProjectController::__invoke
* @route '/projects/agents/{agent}'
*/
const AddAgentProjectController = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AddAgentProjectController.url(args, options),
    method: 'post',
})

AddAgentProjectController.definition = {
    methods: ["post"],
    url: '/projects/agents/{agent}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\AddAgentProjectController::__invoke
* @route '/projects/agents/{agent}'
*/
AddAgentProjectController.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return AddAgentProjectController.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\AddAgentProjectController::__invoke
* @route '/projects/agents/{agent}'
*/
AddAgentProjectController.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AddAgentProjectController.url(args, options),
    method: 'post',
})

export default AddAgentProjectController