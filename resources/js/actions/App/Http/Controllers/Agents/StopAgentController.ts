import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Agents\StopAgentController::__invoke
* @see app/Http/Controllers/Agents/StopAgentController.php:19
* @route '/agents/{agent}/stop'
*/
const StopAgentController = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StopAgentController.url(args, options),
    method: 'post',
})

StopAgentController.definition = {
    methods: ["post"],
    url: '/agents/{agent}/stop',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\StopAgentController::__invoke
* @see app/Http/Controllers/Agents/StopAgentController.php:19
* @route '/agents/{agent}/stop'
*/
StopAgentController.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return StopAgentController.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\StopAgentController::__invoke
* @see app/Http/Controllers/Agents/StopAgentController.php:19
* @route '/agents/{agent}/stop'
*/
StopAgentController.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StopAgentController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\StopAgentController::__invoke
* @see app/Http/Controllers/Agents/StopAgentController.php:19
* @route '/agents/{agent}/stop'
*/
const StopAgentControllerForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StopAgentController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\StopAgentController::__invoke
* @see app/Http/Controllers/Agents/StopAgentController.php:19
* @route '/agents/{agent}/stop'
*/
StopAgentControllerForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StopAgentController.url(args, options),
    method: 'post',
})

StopAgentController.form = StopAgentControllerForm

export default StopAgentController