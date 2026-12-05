import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Tasks\Http\Controllers\AgentTasksController::__invoke
* @see domain/Tasks/src/Http/Controllers/AgentTasksController.php:16
* @route '/agents/{agent}/tasks'
*/
const AgentTasksController = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AgentTasksController.url(args, options),
    method: 'get',
})

AgentTasksController.definition = {
    methods: ["get","head"],
    url: '/agents/{agent}/tasks',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Controllers\AgentTasksController::__invoke
* @see domain/Tasks/src/Http/Controllers/AgentTasksController.php:16
* @route '/agents/{agent}/tasks'
*/
AgentTasksController.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return AgentTasksController.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\AgentTasksController::__invoke
* @see domain/Tasks/src/Http/Controllers/AgentTasksController.php:16
* @route '/agents/{agent}/tasks'
*/
AgentTasksController.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AgentTasksController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\AgentTasksController::__invoke
* @see domain/Tasks/src/Http/Controllers/AgentTasksController.php:16
* @route '/agents/{agent}/tasks'
*/
AgentTasksController.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AgentTasksController.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\AgentTasksController::__invoke
* @see domain/Tasks/src/Http/Controllers/AgentTasksController.php:16
* @route '/agents/{agent}/tasks'
*/
const AgentTasksControllerForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentTasksController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\AgentTasksController::__invoke
* @see domain/Tasks/src/Http/Controllers/AgentTasksController.php:16
* @route '/agents/{agent}/tasks'
*/
AgentTasksControllerForm.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentTasksController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\AgentTasksController::__invoke
* @see domain/Tasks/src/Http/Controllers/AgentTasksController.php:16
* @route '/agents/{agent}/tasks'
*/
AgentTasksControllerForm.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentTasksController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

AgentTasksController.form = AgentTasksControllerForm

export default AgentTasksController