import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Agents\SwitchAgentController::__invoke
* @see app/Http/Controllers/Agents/SwitchAgentController.php:17
* @route '/agents/{agent}/switch'
*/
const SwitchAgentController = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SwitchAgentController.url(args, options),
    method: 'post',
})

SwitchAgentController.definition = {
    methods: ["post"],
    url: '/agents/{agent}/switch',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\SwitchAgentController::__invoke
* @see app/Http/Controllers/Agents/SwitchAgentController.php:17
* @route '/agents/{agent}/switch'
*/
SwitchAgentController.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return SwitchAgentController.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\SwitchAgentController::__invoke
* @see app/Http/Controllers/Agents/SwitchAgentController.php:17
* @route '/agents/{agent}/switch'
*/
SwitchAgentController.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SwitchAgentController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\SwitchAgentController::__invoke
* @see app/Http/Controllers/Agents/SwitchAgentController.php:17
* @route '/agents/{agent}/switch'
*/
const SwitchAgentControllerForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SwitchAgentController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\SwitchAgentController::__invoke
* @see app/Http/Controllers/Agents/SwitchAgentController.php:17
* @route '/agents/{agent}/switch'
*/
SwitchAgentControllerForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SwitchAgentController.url(args, options),
    method: 'post',
})

SwitchAgentController.form = SwitchAgentControllerForm

export default SwitchAgentController