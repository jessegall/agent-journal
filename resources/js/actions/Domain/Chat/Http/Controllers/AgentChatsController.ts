import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\AgentChatsController::__invoke
* @see domain/Chat/src/Http/Controllers/AgentChatsController.php:14
* @route '/agents/{agent}/chats'
*/
const AgentChatsController = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AgentChatsController.url(args, options),
    method: 'get',
})

AgentChatsController.definition = {
    methods: ["get","head"],
    url: '/agents/{agent}/chats',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\AgentChatsController::__invoke
* @see domain/Chat/src/Http/Controllers/AgentChatsController.php:14
* @route '/agents/{agent}/chats'
*/
AgentChatsController.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return AgentChatsController.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\AgentChatsController::__invoke
* @see domain/Chat/src/Http/Controllers/AgentChatsController.php:14
* @route '/agents/{agent}/chats'
*/
AgentChatsController.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AgentChatsController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\AgentChatsController::__invoke
* @see domain/Chat/src/Http/Controllers/AgentChatsController.php:14
* @route '/agents/{agent}/chats'
*/
AgentChatsController.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AgentChatsController.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\AgentChatsController::__invoke
* @see domain/Chat/src/Http/Controllers/AgentChatsController.php:14
* @route '/agents/{agent}/chats'
*/
const AgentChatsControllerForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentChatsController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\AgentChatsController::__invoke
* @see domain/Chat/src/Http/Controllers/AgentChatsController.php:14
* @route '/agents/{agent}/chats'
*/
AgentChatsControllerForm.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentChatsController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\AgentChatsController::__invoke
* @see domain/Chat/src/Http/Controllers/AgentChatsController.php:14
* @route '/agents/{agent}/chats'
*/
AgentChatsControllerForm.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentChatsController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

AgentChatsController.form = AgentChatsControllerForm

export default AgentChatsController