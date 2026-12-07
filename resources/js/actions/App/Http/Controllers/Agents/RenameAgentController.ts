import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Agents\RenameAgentController::__invoke
* @see app/Http/Controllers/Agents/RenameAgentController.php:17
* @route '/agents/{agent}/rename'
*/
const RenameAgentController = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RenameAgentController.url(args, options),
    method: 'post',
})

RenameAgentController.definition = {
    methods: ["post"],
    url: '/agents/{agent}/rename',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\RenameAgentController::__invoke
* @see app/Http/Controllers/Agents/RenameAgentController.php:17
* @route '/agents/{agent}/rename'
*/
RenameAgentController.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RenameAgentController.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\RenameAgentController::__invoke
* @see app/Http/Controllers/Agents/RenameAgentController.php:17
* @route '/agents/{agent}/rename'
*/
RenameAgentController.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RenameAgentController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\RenameAgentController::__invoke
* @see app/Http/Controllers/Agents/RenameAgentController.php:17
* @route '/agents/{agent}/rename'
*/
const RenameAgentControllerForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RenameAgentController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\RenameAgentController::__invoke
* @see app/Http/Controllers/Agents/RenameAgentController.php:17
* @route '/agents/{agent}/rename'
*/
RenameAgentControllerForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RenameAgentController.url(args, options),
    method: 'post',
})

RenameAgentController.form = RenameAgentControllerForm

export default RenameAgentController