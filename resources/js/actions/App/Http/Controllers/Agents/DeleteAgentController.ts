import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Agents\DeleteAgentController::__invoke
* @see app/Http/Controllers/Agents/DeleteAgentController.php:22
* @route '/agents/{agent}/delete'
*/
const DeleteAgentController = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteAgentController.url(args, options),
    method: 'post',
})

DeleteAgentController.definition = {
    methods: ["post"],
    url: '/agents/{agent}/delete',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\DeleteAgentController::__invoke
* @see app/Http/Controllers/Agents/DeleteAgentController.php:22
* @route '/agents/{agent}/delete'
*/
DeleteAgentController.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return DeleteAgentController.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\DeleteAgentController::__invoke
* @see app/Http/Controllers/Agents/DeleteAgentController.php:22
* @route '/agents/{agent}/delete'
*/
DeleteAgentController.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteAgentController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\DeleteAgentController::__invoke
* @see app/Http/Controllers/Agents/DeleteAgentController.php:22
* @route '/agents/{agent}/delete'
*/
const DeleteAgentControllerForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DeleteAgentController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\DeleteAgentController::__invoke
* @see app/Http/Controllers/Agents/DeleteAgentController.php:22
* @route '/agents/{agent}/delete'
*/
DeleteAgentControllerForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DeleteAgentController.url(args, options),
    method: 'post',
})

DeleteAgentController.form = DeleteAgentControllerForm

export default DeleteAgentController