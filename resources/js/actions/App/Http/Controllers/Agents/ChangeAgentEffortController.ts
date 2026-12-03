import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Agents\ChangeAgentEffortController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentEffortController.php:20
* @route '/agents/{agent}/effort'
*/
const ChangeAgentEffortController = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChangeAgentEffortController.url(args, options),
    method: 'post',
})

ChangeAgentEffortController.definition = {
    methods: ["post"],
    url: '/agents/{agent}/effort',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\ChangeAgentEffortController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentEffortController.php:20
* @route '/agents/{agent}/effort'
*/
ChangeAgentEffortController.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ChangeAgentEffortController.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\ChangeAgentEffortController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentEffortController.php:20
* @route '/agents/{agent}/effort'
*/
ChangeAgentEffortController.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChangeAgentEffortController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ChangeAgentEffortController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentEffortController.php:20
* @route '/agents/{agent}/effort'
*/
const ChangeAgentEffortControllerForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChangeAgentEffortController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ChangeAgentEffortController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentEffortController.php:20
* @route '/agents/{agent}/effort'
*/
ChangeAgentEffortControllerForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChangeAgentEffortController.url(args, options),
    method: 'post',
})

ChangeAgentEffortController.form = ChangeAgentEffortControllerForm

export default ChangeAgentEffortController