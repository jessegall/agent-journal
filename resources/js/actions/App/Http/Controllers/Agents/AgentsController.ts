import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Agents\AgentsController::index
* @see app/Http/Controllers/Agents/AgentsController.php:19
* @route '/agents'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/agents',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Agents\AgentsController::index
* @see app/Http/Controllers/Agents/AgentsController.php:19
* @route '/agents'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\AgentsController::index
* @see app/Http/Controllers/Agents/AgentsController.php:19
* @route '/agents'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::index
* @see app/Http/Controllers/Agents/AgentsController.php:19
* @route '/agents'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::index
* @see app/Http/Controllers/Agents/AgentsController.php:19
* @route '/agents'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::index
* @see app/Http/Controllers/Agents/AgentsController.php:19
* @route '/agents'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::index
* @see app/Http/Controllers/Agents/AgentsController.php:19
* @route '/agents'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\Agents\AgentsController::general
* @see app/Http/Controllers/Agents/AgentsController.php:24
* @route '/agents/{agent}'
*/
export const general = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: general.url(args, options),
    method: 'get',
})

general.definition = {
    methods: ["get","head"],
    url: '/agents/{agent}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Agents\AgentsController::general
* @see app/Http/Controllers/Agents/AgentsController.php:24
* @route '/agents/{agent}'
*/
general.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return general.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\AgentsController::general
* @see app/Http/Controllers/Agents/AgentsController.php:24
* @route '/agents/{agent}'
*/
general.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: general.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::general
* @see app/Http/Controllers/Agents/AgentsController.php:24
* @route '/agents/{agent}'
*/
general.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: general.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::general
* @see app/Http/Controllers/Agents/AgentsController.php:24
* @route '/agents/{agent}'
*/
const generalForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: general.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::general
* @see app/Http/Controllers/Agents/AgentsController.php:24
* @route '/agents/{agent}'
*/
generalForm.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: general.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::general
* @see app/Http/Controllers/Agents/AgentsController.php:24
* @route '/agents/{agent}'
*/
generalForm.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: general.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

general.form = generalForm

/**
* @see \App\Http\Controllers\Agents\AgentsController::sessions
* @see app/Http/Controllers/Agents/AgentsController.php:29
* @route '/agents/{agent}/sessions'
*/
export const sessions = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: sessions.url(args, options),
    method: 'get',
})

sessions.definition = {
    methods: ["get","head"],
    url: '/agents/{agent}/sessions',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Agents\AgentsController::sessions
* @see app/Http/Controllers/Agents/AgentsController.php:29
* @route '/agents/{agent}/sessions'
*/
sessions.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return sessions.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\AgentsController::sessions
* @see app/Http/Controllers/Agents/AgentsController.php:29
* @route '/agents/{agent}/sessions'
*/
sessions.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: sessions.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::sessions
* @see app/Http/Controllers/Agents/AgentsController.php:29
* @route '/agents/{agent}/sessions'
*/
sessions.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: sessions.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::sessions
* @see app/Http/Controllers/Agents/AgentsController.php:29
* @route '/agents/{agent}/sessions'
*/
const sessionsForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sessions.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::sessions
* @see app/Http/Controllers/Agents/AgentsController.php:29
* @route '/agents/{agent}/sessions'
*/
sessionsForm.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sessions.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::sessions
* @see app/Http/Controllers/Agents/AgentsController.php:29
* @route '/agents/{agent}/sessions'
*/
sessionsForm.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sessions.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

sessions.form = sessionsForm

/**
* @see \App\Http\Controllers\Agents\AgentsController::subagents
* @see app/Http/Controllers/Agents/AgentsController.php:34
* @route '/agents/{agent}/subagents'
*/
export const subagents = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: subagents.url(args, options),
    method: 'get',
})

subagents.definition = {
    methods: ["get","head"],
    url: '/agents/{agent}/subagents',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Agents\AgentsController::subagents
* @see app/Http/Controllers/Agents/AgentsController.php:34
* @route '/agents/{agent}/subagents'
*/
subagents.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return subagents.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\AgentsController::subagents
* @see app/Http/Controllers/Agents/AgentsController.php:34
* @route '/agents/{agent}/subagents'
*/
subagents.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: subagents.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::subagents
* @see app/Http/Controllers/Agents/AgentsController.php:34
* @route '/agents/{agent}/subagents'
*/
subagents.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: subagents.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::subagents
* @see app/Http/Controllers/Agents/AgentsController.php:34
* @route '/agents/{agent}/subagents'
*/
const subagentsForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: subagents.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::subagents
* @see app/Http/Controllers/Agents/AgentsController.php:34
* @route '/agents/{agent}/subagents'
*/
subagentsForm.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: subagents.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::subagents
* @see app/Http/Controllers/Agents/AgentsController.php:34
* @route '/agents/{agent}/subagents'
*/
subagentsForm.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: subagents.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

subagents.form = subagentsForm

const AgentsController = { index, general, sessions, subagents }

export default AgentsController