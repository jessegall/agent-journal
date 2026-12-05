import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\AgentSheetsController::activity
* @see domain/Chat/src/Http/Controllers/AgentSheetsController.php:17
* @route '/agents/{agent}/activity'
*/
export const activity = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: activity.url(args, options),
    method: 'get',
})

activity.definition = {
    methods: ["get","head"],
    url: '/agents/{agent}/activity',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\AgentSheetsController::activity
* @see domain/Chat/src/Http/Controllers/AgentSheetsController.php:17
* @route '/agents/{agent}/activity'
*/
activity.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return activity.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\AgentSheetsController::activity
* @see domain/Chat/src/Http/Controllers/AgentSheetsController.php:17
* @route '/agents/{agent}/activity'
*/
activity.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: activity.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\AgentSheetsController::activity
* @see domain/Chat/src/Http/Controllers/AgentSheetsController.php:17
* @route '/agents/{agent}/activity'
*/
activity.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: activity.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\AgentSheetsController::activity
* @see domain/Chat/src/Http/Controllers/AgentSheetsController.php:17
* @route '/agents/{agent}/activity'
*/
const activityForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: activity.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\AgentSheetsController::activity
* @see domain/Chat/src/Http/Controllers/AgentSheetsController.php:17
* @route '/agents/{agent}/activity'
*/
activityForm.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: activity.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\AgentSheetsController::activity
* @see domain/Chat/src/Http/Controllers/AgentSheetsController.php:17
* @route '/agents/{agent}/activity'
*/
activityForm.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: activity.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

activity.form = activityForm

/**
* @see \Domain\Chat\Http\Controllers\AgentSheetsController::terminal
* @see domain/Chat/src/Http/Controllers/AgentSheetsController.php:22
* @route '/agents/{agent}/terminal'
*/
export const terminal = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: terminal.url(args, options),
    method: 'get',
})

terminal.definition = {
    methods: ["get","head"],
    url: '/agents/{agent}/terminal',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\AgentSheetsController::terminal
* @see domain/Chat/src/Http/Controllers/AgentSheetsController.php:22
* @route '/agents/{agent}/terminal'
*/
terminal.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return terminal.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\AgentSheetsController::terminal
* @see domain/Chat/src/Http/Controllers/AgentSheetsController.php:22
* @route '/agents/{agent}/terminal'
*/
terminal.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: terminal.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\AgentSheetsController::terminal
* @see domain/Chat/src/Http/Controllers/AgentSheetsController.php:22
* @route '/agents/{agent}/terminal'
*/
terminal.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: terminal.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\AgentSheetsController::terminal
* @see domain/Chat/src/Http/Controllers/AgentSheetsController.php:22
* @route '/agents/{agent}/terminal'
*/
const terminalForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: terminal.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\AgentSheetsController::terminal
* @see domain/Chat/src/Http/Controllers/AgentSheetsController.php:22
* @route '/agents/{agent}/terminal'
*/
terminalForm.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: terminal.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\AgentSheetsController::terminal
* @see domain/Chat/src/Http/Controllers/AgentSheetsController.php:22
* @route '/agents/{agent}/terminal'
*/
terminalForm.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: terminal.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

terminal.form = terminalForm

const AgentSheetsController = { activity, terminal }

export default AgentSheetsController