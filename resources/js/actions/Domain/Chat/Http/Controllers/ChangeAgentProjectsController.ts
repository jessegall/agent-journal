import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\ChangeAgentProjectsController::__invoke
* @see domain/Chat/src/Http/Controllers/ChangeAgentProjectsController.php:17
* @route '/chat/agents/{agent}/projects'
*/
const ChangeAgentProjectsController = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChangeAgentProjectsController.url(args, options),
    method: 'post',
})

ChangeAgentProjectsController.definition = {
    methods: ["post"],
    url: '/chat/agents/{agent}/projects',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\ChangeAgentProjectsController::__invoke
* @see domain/Chat/src/Http/Controllers/ChangeAgentProjectsController.php:17
* @route '/chat/agents/{agent}/projects'
*/
ChangeAgentProjectsController.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ChangeAgentProjectsController.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ChangeAgentProjectsController::__invoke
* @see domain/Chat/src/Http/Controllers/ChangeAgentProjectsController.php:17
* @route '/chat/agents/{agent}/projects'
*/
ChangeAgentProjectsController.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChangeAgentProjectsController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ChangeAgentProjectsController::__invoke
* @see domain/Chat/src/Http/Controllers/ChangeAgentProjectsController.php:17
* @route '/chat/agents/{agent}/projects'
*/
const ChangeAgentProjectsControllerForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChangeAgentProjectsController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Chat\Http\Controllers\ChangeAgentProjectsController::__invoke
* @see domain/Chat/src/Http/Controllers/ChangeAgentProjectsController.php:17
* @route '/chat/agents/{agent}/projects'
*/
ChangeAgentProjectsControllerForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChangeAgentProjectsController.url(args, options),
    method: 'post',
})

ChangeAgentProjectsController.form = ChangeAgentProjectsControllerForm

export default ChangeAgentProjectsController