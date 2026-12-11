import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Agents\Http\Controllers\DeleteAgentController::__invoke
* @see domain/Agents/src/Http/Controllers/DeleteAgentController.php:27
* @route '/agents/{agent}/remove'
*/
const DeleteAgentController = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteAgentController.url(args, options),
    method: 'post',
})

DeleteAgentController.definition = {
    methods: ["post"],
    url: '/agents/{agent}/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Agents\Http\Controllers\DeleteAgentController::__invoke
* @see domain/Agents/src/Http/Controllers/DeleteAgentController.php:27
* @route '/agents/{agent}/remove'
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
* @see \Domain\Agents\Http\Controllers\DeleteAgentController::__invoke
* @see domain/Agents/src/Http/Controllers/DeleteAgentController.php:27
* @route '/agents/{agent}/remove'
*/
DeleteAgentController.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteAgentController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Agents\Http\Controllers\DeleteAgentController::__invoke
* @see domain/Agents/src/Http/Controllers/DeleteAgentController.php:27
* @route '/agents/{agent}/remove'
*/
const DeleteAgentControllerForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DeleteAgentController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Agents\Http\Controllers\DeleteAgentController::__invoke
* @see domain/Agents/src/Http/Controllers/DeleteAgentController.php:27
* @route '/agents/{agent}/remove'
*/
DeleteAgentControllerForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DeleteAgentController.url(args, options),
    method: 'post',
})

DeleteAgentController.form = DeleteAgentControllerForm

export default DeleteAgentController