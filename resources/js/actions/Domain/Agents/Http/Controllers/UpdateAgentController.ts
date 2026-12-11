import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Agents\Http\Controllers\UpdateAgentController::__invoke
* @see domain/Agents/src/Http/Controllers/UpdateAgentController.php:27
* @route '/agents/{agent}'
*/
const UpdateAgentController = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateAgentController.url(args, options),
    method: 'post',
})

UpdateAgentController.definition = {
    methods: ["post"],
    url: '/agents/{agent}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Agents\Http\Controllers\UpdateAgentController::__invoke
* @see domain/Agents/src/Http/Controllers/UpdateAgentController.php:27
* @route '/agents/{agent}'
*/
UpdateAgentController.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return UpdateAgentController.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Agents\Http\Controllers\UpdateAgentController::__invoke
* @see domain/Agents/src/Http/Controllers/UpdateAgentController.php:27
* @route '/agents/{agent}'
*/
UpdateAgentController.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateAgentController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Agents\Http\Controllers\UpdateAgentController::__invoke
* @see domain/Agents/src/Http/Controllers/UpdateAgentController.php:27
* @route '/agents/{agent}'
*/
const UpdateAgentControllerForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateAgentController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Agents\Http\Controllers\UpdateAgentController::__invoke
* @see domain/Agents/src/Http/Controllers/UpdateAgentController.php:27
* @route '/agents/{agent}'
*/
UpdateAgentControllerForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateAgentController.url(args, options),
    method: 'post',
})

UpdateAgentController.form = UpdateAgentControllerForm

export default UpdateAgentController