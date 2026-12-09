import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Agents\RetireAgentController::__invoke
* @see app/Http/Controllers/Agents/RetireAgentController.php:21
* @route '/agents/retire'
*/
export const retire = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retire.url(options),
    method: 'post',
})

retire.definition = {
    methods: ["post"],
    url: '/agents/retire',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\RetireAgentController::__invoke
* @see app/Http/Controllers/Agents/RetireAgentController.php:21
* @route '/agents/retire'
*/
retire.url = (options?: RouteQueryOptions) => {
    return retire.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\RetireAgentController::__invoke
* @see app/Http/Controllers/Agents/RetireAgentController.php:21
* @route '/agents/retire'
*/
retire.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retire.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\RetireAgentController::__invoke
* @see app/Http/Controllers/Agents/RetireAgentController.php:21
* @route '/agents/retire'
*/
const retireForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: retire.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\RetireAgentController::__invoke
* @see app/Http/Controllers/Agents/RetireAgentController.php:21
* @route '/agents/retire'
*/
retireForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: retire.url(options),
    method: 'post',
})

retire.form = retireForm

/**
* @see \App\Http\Controllers\Agents\AgentsController::list
* @see app/Http/Controllers/Agents/AgentsController.php:19
* @route '/agents'
*/
export const list = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: list.url(options),
    method: 'get',
})

list.definition = {
    methods: ["get","head"],
    url: '/agents',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Agents\AgentsController::list
* @see app/Http/Controllers/Agents/AgentsController.php:19
* @route '/agents'
*/
list.url = (options?: RouteQueryOptions) => {
    return list.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\AgentsController::list
* @see app/Http/Controllers/Agents/AgentsController.php:19
* @route '/agents'
*/
list.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: list.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::list
* @see app/Http/Controllers/Agents/AgentsController.php:19
* @route '/agents'
*/
list.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: list.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::list
* @see app/Http/Controllers/Agents/AgentsController.php:19
* @route '/agents'
*/
const listForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::list
* @see app/Http/Controllers/Agents/AgentsController.php:19
* @route '/agents'
*/
listForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::list
* @see app/Http/Controllers/Agents/AgentsController.php:19
* @route '/agents'
*/
listForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

list.form = listForm

/**
* @see \App\Http\Controllers\Agents\AgentsController::agent
* @see app/Http/Controllers/Agents/AgentsController.php:24
* @route '/agents/{agent}'
*/
export const agent = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: agent.url(args, options),
    method: 'get',
})

agent.definition = {
    methods: ["get","head"],
    url: '/agents/{agent}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Agents\AgentsController::agent
* @see app/Http/Controllers/Agents/AgentsController.php:24
* @route '/agents/{agent}'
*/
agent.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return agent.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\AgentsController::agent
* @see app/Http/Controllers/Agents/AgentsController.php:24
* @route '/agents/{agent}'
*/
agent.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: agent.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::agent
* @see app/Http/Controllers/Agents/AgentsController.php:24
* @route '/agents/{agent}'
*/
agent.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: agent.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::agent
* @see app/Http/Controllers/Agents/AgentsController.php:24
* @route '/agents/{agent}'
*/
const agentForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: agent.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::agent
* @see app/Http/Controllers/Agents/AgentsController.php:24
* @route '/agents/{agent}'
*/
agentForm.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: agent.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::agent
* @see app/Http/Controllers/Agents/AgentsController.php:24
* @route '/agents/{agent}'
*/
agentForm.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: agent.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

agent.form = agentForm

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

/**
* @see \App\Http\Controllers\Agents\DeleteAgentController::__invoke
* @see app/Http/Controllers/Agents/DeleteAgentController.php:22
* @route '/agents/{agent}/delete'
*/
export const deleteMethod = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deleteMethod.url(args, options),
    method: 'post',
})

deleteMethod.definition = {
    methods: ["post"],
    url: '/agents/{agent}/delete',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\DeleteAgentController::__invoke
* @see app/Http/Controllers/Agents/DeleteAgentController.php:22
* @route '/agents/{agent}/delete'
*/
deleteMethod.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return deleteMethod.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\DeleteAgentController::__invoke
* @see app/Http/Controllers/Agents/DeleteAgentController.php:22
* @route '/agents/{agent}/delete'
*/
deleteMethod.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deleteMethod.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\DeleteAgentController::__invoke
* @see app/Http/Controllers/Agents/DeleteAgentController.php:22
* @route '/agents/{agent}/delete'
*/
const deleteMethodForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: deleteMethod.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\DeleteAgentController::__invoke
* @see app/Http/Controllers/Agents/DeleteAgentController.php:22
* @route '/agents/{agent}/delete'
*/
deleteMethodForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: deleteMethod.url(args, options),
    method: 'post',
})

deleteMethod.form = deleteMethodForm

/**
* @see \App\Http\Controllers\Agents\RenameAgentController::__invoke
* @see app/Http/Controllers/Agents/RenameAgentController.php:17
* @route '/agents/{agent}/rename'
*/
export const rename = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: rename.url(args, options),
    method: 'post',
})

rename.definition = {
    methods: ["post"],
    url: '/agents/{agent}/rename',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\RenameAgentController::__invoke
* @see app/Http/Controllers/Agents/RenameAgentController.php:17
* @route '/agents/{agent}/rename'
*/
rename.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return rename.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\RenameAgentController::__invoke
* @see app/Http/Controllers/Agents/RenameAgentController.php:17
* @route '/agents/{agent}/rename'
*/
rename.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: rename.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\RenameAgentController::__invoke
* @see app/Http/Controllers/Agents/RenameAgentController.php:17
* @route '/agents/{agent}/rename'
*/
const renameForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: rename.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\RenameAgentController::__invoke
* @see app/Http/Controllers/Agents/RenameAgentController.php:17
* @route '/agents/{agent}/rename'
*/
renameForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: rename.url(args, options),
    method: 'post',
})

rename.form = renameForm

/**
* @see \App\Http\Controllers\Agents\StopAgentController::__invoke
* @see app/Http/Controllers/Agents/StopAgentController.php:19
* @route '/agents/{agent}/stop'
*/
export const stop = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: stop.url(args, options),
    method: 'post',
})

stop.definition = {
    methods: ["post"],
    url: '/agents/{agent}/stop',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\StopAgentController::__invoke
* @see app/Http/Controllers/Agents/StopAgentController.php:19
* @route '/agents/{agent}/stop'
*/
stop.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return stop.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\StopAgentController::__invoke
* @see app/Http/Controllers/Agents/StopAgentController.php:19
* @route '/agents/{agent}/stop'
*/
stop.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: stop.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\StopAgentController::__invoke
* @see app/Http/Controllers/Agents/StopAgentController.php:19
* @route '/agents/{agent}/stop'
*/
const stopForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: stop.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\StopAgentController::__invoke
* @see app/Http/Controllers/Agents/StopAgentController.php:19
* @route '/agents/{agent}/stop'
*/
stopForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: stop.url(args, options),
    method: 'post',
})

stop.form = stopForm

/**
* @see \App\Http\Controllers\Agents\RetryProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/RetryProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/retry'
*/
export const retryProviderSession = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retryProviderSession.url(args, options),
    method: 'post',
})

retryProviderSession.definition = {
    methods: ["post"],
    url: '/agents/{agent}/provider-session/retry',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\RetryProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/RetryProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/retry'
*/
retryProviderSession.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return retryProviderSession.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\RetryProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/RetryProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/retry'
*/
retryProviderSession.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retryProviderSession.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\RetryProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/RetryProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/retry'
*/
const retryProviderSessionForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: retryProviderSession.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\RetryProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/RetryProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/retry'
*/
retryProviderSessionForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: retryProviderSession.url(args, options),
    method: 'post',
})

retryProviderSession.form = retryProviderSessionForm

/**
* @see \App\Http\Controllers\Agents\StartNewProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/StartNewProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/new'
*/
export const newProviderSession = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: newProviderSession.url(args, options),
    method: 'post',
})

newProviderSession.definition = {
    methods: ["post"],
    url: '/agents/{agent}/provider-session/new',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\StartNewProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/StartNewProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/new'
*/
newProviderSession.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return newProviderSession.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\StartNewProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/StartNewProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/new'
*/
newProviderSession.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: newProviderSession.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\StartNewProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/StartNewProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/new'
*/
const newProviderSessionForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: newProviderSession.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\StartNewProviderSessionController::__invoke
* @see app/Http/Controllers/Agents/StartNewProviderSessionController.php:19
* @route '/agents/{agent}/provider-session/new'
*/
newProviderSessionForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: newProviderSession.url(args, options),
    method: 'post',
})

newProviderSession.form = newProviderSessionForm

/**
* @see \App\Http\Controllers\Agents\ChangeAgentModelController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentModelController.php:20
* @route '/agents/{agent}/model'
*/
export const model = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: model.url(args, options),
    method: 'post',
})

model.definition = {
    methods: ["post"],
    url: '/agents/{agent}/model',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\ChangeAgentModelController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentModelController.php:20
* @route '/agents/{agent}/model'
*/
model.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return model.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\ChangeAgentModelController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentModelController.php:20
* @route '/agents/{agent}/model'
*/
model.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: model.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ChangeAgentModelController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentModelController.php:20
* @route '/agents/{agent}/model'
*/
const modelForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: model.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ChangeAgentModelController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentModelController.php:20
* @route '/agents/{agent}/model'
*/
modelForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: model.url(args, options),
    method: 'post',
})

model.form = modelForm

/**
* @see \App\Http\Controllers\Agents\ChangeAgentEffortController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentEffortController.php:20
* @route '/agents/{agent}/effort'
*/
export const effort = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: effort.url(args, options),
    method: 'post',
})

effort.definition = {
    methods: ["post"],
    url: '/agents/{agent}/effort',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\ChangeAgentEffortController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentEffortController.php:20
* @route '/agents/{agent}/effort'
*/
effort.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return effort.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\ChangeAgentEffortController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentEffortController.php:20
* @route '/agents/{agent}/effort'
*/
effort.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: effort.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ChangeAgentEffortController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentEffortController.php:20
* @route '/agents/{agent}/effort'
*/
const effortForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: effort.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ChangeAgentEffortController::__invoke
* @see app/Http/Controllers/Agents/ChangeAgentEffortController.php:20
* @route '/agents/{agent}/effort'
*/
effortForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: effort.url(args, options),
    method: 'post',
})

effort.form = effortForm

/**
* @see \App\Http\Controllers\Agents\SwitchAgentController::__invoke
* @see app/Http/Controllers/Agents/SwitchAgentController.php:17
* @route '/agents/{agent}/switch'
*/
export const switchMethod = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: switchMethod.url(args, options),
    method: 'post',
})

switchMethod.definition = {
    methods: ["post"],
    url: '/agents/{agent}/switch',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\SwitchAgentController::__invoke
* @see app/Http/Controllers/Agents/SwitchAgentController.php:17
* @route '/agents/{agent}/switch'
*/
switchMethod.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return switchMethod.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\SwitchAgentController::__invoke
* @see app/Http/Controllers/Agents/SwitchAgentController.php:17
* @route '/agents/{agent}/switch'
*/
switchMethod.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: switchMethod.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\SwitchAgentController::__invoke
* @see app/Http/Controllers/Agents/SwitchAgentController.php:17
* @route '/agents/{agent}/switch'
*/
const switchMethodForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: switchMethod.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\SwitchAgentController::__invoke
* @see app/Http/Controllers/Agents/SwitchAgentController.php:17
* @route '/agents/{agent}/switch'
*/
switchMethodForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: switchMethod.url(args, options),
    method: 'post',
})

switchMethod.form = switchMethodForm

/**
* @see \App\Http\Controllers\Agents\ChooseNextSessionOptionsController::__invoke
* @see app/Http/Controllers/Agents/ChooseNextSessionOptionsController.php:17
* @route '/agents/{agent}/next-start'
*/
export const nextStart = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: nextStart.url(args, options),
    method: 'post',
})

nextStart.definition = {
    methods: ["post"],
    url: '/agents/{agent}/next-start',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\ChooseNextSessionOptionsController::__invoke
* @see app/Http/Controllers/Agents/ChooseNextSessionOptionsController.php:17
* @route '/agents/{agent}/next-start'
*/
nextStart.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return nextStart.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\ChooseNextSessionOptionsController::__invoke
* @see app/Http/Controllers/Agents/ChooseNextSessionOptionsController.php:17
* @route '/agents/{agent}/next-start'
*/
nextStart.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: nextStart.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ChooseNextSessionOptionsController::__invoke
* @see app/Http/Controllers/Agents/ChooseNextSessionOptionsController.php:17
* @route '/agents/{agent}/next-start'
*/
const nextStartForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: nextStart.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ChooseNextSessionOptionsController::__invoke
* @see app/Http/Controllers/Agents/ChooseNextSessionOptionsController.php:17
* @route '/agents/{agent}/next-start'
*/
nextStartForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: nextStart.url(args, options),
    method: 'post',
})

nextStart.form = nextStartForm

/**
* @see \App\Http\Controllers\Agents\ReleaseStopHoldController::__invoke
* @see app/Http/Controllers/Agents/ReleaseStopHoldController.php:17
* @route '/agents/{agent}/stop-holds/{hold}/release'
*/
export const releaseStopHold = (args: { agent: string | number, hold: string | number } | [agent: string | number, hold: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: releaseStopHold.url(args, options),
    method: 'post',
})

releaseStopHold.definition = {
    methods: ["post"],
    url: '/agents/{agent}/stop-holds/{hold}/release',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Agents\ReleaseStopHoldController::__invoke
* @see app/Http/Controllers/Agents/ReleaseStopHoldController.php:17
* @route '/agents/{agent}/stop-holds/{hold}/release'
*/
releaseStopHold.url = (args: { agent: string | number, hold: string | number } | [agent: string | number, hold: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            agent: args[0],
            hold: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        agent: args.agent,
        hold: args.hold,
    }

    return releaseStopHold.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace('{hold}', parsedArgs.hold.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\ReleaseStopHoldController::__invoke
* @see app/Http/Controllers/Agents/ReleaseStopHoldController.php:17
* @route '/agents/{agent}/stop-holds/{hold}/release'
*/
releaseStopHold.post = (args: { agent: string | number, hold: string | number } | [agent: string | number, hold: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: releaseStopHold.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ReleaseStopHoldController::__invoke
* @see app/Http/Controllers/Agents/ReleaseStopHoldController.php:17
* @route '/agents/{agent}/stop-holds/{hold}/release'
*/
const releaseStopHoldForm = (args: { agent: string | number, hold: string | number } | [agent: string | number, hold: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: releaseStopHold.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ReleaseStopHoldController::__invoke
* @see app/Http/Controllers/Agents/ReleaseStopHoldController.php:17
* @route '/agents/{agent}/stop-holds/{hold}/release'
*/
releaseStopHoldForm.post = (args: { agent: string | number, hold: string | number } | [agent: string | number, hold: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: releaseStopHold.url(args, options),
    method: 'post',
})

releaseStopHold.form = releaseStopHoldForm

/**
* @see \Domain\Tasks\Http\Controllers\AgentTasksController::__invoke
* @see domain/Tasks/src/Http/Controllers/AgentTasksController.php:16
* @route '/agents/{agent}/tasks'
*/
export const tasks = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: tasks.url(args, options),
    method: 'get',
})

tasks.definition = {
    methods: ["get","head"],
    url: '/agents/{agent}/tasks',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Controllers\AgentTasksController::__invoke
* @see domain/Tasks/src/Http/Controllers/AgentTasksController.php:16
* @route '/agents/{agent}/tasks'
*/
tasks.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return tasks.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\AgentTasksController::__invoke
* @see domain/Tasks/src/Http/Controllers/AgentTasksController.php:16
* @route '/agents/{agent}/tasks'
*/
tasks.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: tasks.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\AgentTasksController::__invoke
* @see domain/Tasks/src/Http/Controllers/AgentTasksController.php:16
* @route '/agents/{agent}/tasks'
*/
tasks.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: tasks.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\AgentTasksController::__invoke
* @see domain/Tasks/src/Http/Controllers/AgentTasksController.php:16
* @route '/agents/{agent}/tasks'
*/
const tasksForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: tasks.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\AgentTasksController::__invoke
* @see domain/Tasks/src/Http/Controllers/AgentTasksController.php:16
* @route '/agents/{agent}/tasks'
*/
tasksForm.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: tasks.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\AgentTasksController::__invoke
* @see domain/Tasks/src/Http/Controllers/AgentTasksController.php:16
* @route '/agents/{agent}/tasks'
*/
tasksForm.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: tasks.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

tasks.form = tasksForm

/**
* @see \Domain\Chat\Http\Controllers\AgentChatsController::__invoke
* @see domain/Chat/src/Http/Controllers/AgentChatsController.php:16
* @route '/agents/{agent}/chats'
*/
export const chats = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: chats.url(args, options),
    method: 'get',
})

chats.definition = {
    methods: ["get","head"],
    url: '/agents/{agent}/chats',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\AgentChatsController::__invoke
* @see domain/Chat/src/Http/Controllers/AgentChatsController.php:16
* @route '/agents/{agent}/chats'
*/
chats.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return chats.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\AgentChatsController::__invoke
* @see domain/Chat/src/Http/Controllers/AgentChatsController.php:16
* @route '/agents/{agent}/chats'
*/
chats.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: chats.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\AgentChatsController::__invoke
* @see domain/Chat/src/Http/Controllers/AgentChatsController.php:16
* @route '/agents/{agent}/chats'
*/
chats.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: chats.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Controllers\AgentChatsController::__invoke
* @see domain/Chat/src/Http/Controllers/AgentChatsController.php:16
* @route '/agents/{agent}/chats'
*/
const chatsForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: chats.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\AgentChatsController::__invoke
* @see domain/Chat/src/Http/Controllers/AgentChatsController.php:16
* @route '/agents/{agent}/chats'
*/
chatsForm.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: chats.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\AgentChatsController::__invoke
* @see domain/Chat/src/Http/Controllers/AgentChatsController.php:16
* @route '/agents/{agent}/chats'
*/
chatsForm.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: chats.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

chats.form = chatsForm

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

const agents = {
    retire: Object.assign(retire, retire),
    list: Object.assign(list, list),
    agent: Object.assign(agent, agent),
    sessions: Object.assign(sessions, sessions),
    subagents: Object.assign(subagents, subagents),
    delete: Object.assign(deleteMethod, deleteMethod),
    rename: Object.assign(rename, rename),
    stop: Object.assign(stop, stop),
    retryProviderSession: Object.assign(retryProviderSession, retryProviderSession),
    newProviderSession: Object.assign(newProviderSession, newProviderSession),
    model: Object.assign(model, model),
    effort: Object.assign(effort, effort),
    switch: Object.assign(switchMethod, switchMethod),
    nextStart: Object.assign(nextStart, nextStart),
    releaseStopHold: Object.assign(releaseStopHold, releaseStopHold),
    tasks: Object.assign(tasks, tasks),
    chats: Object.assign(chats, chats),
    activity: Object.assign(activity, activity),
    terminal: Object.assign(terminal, terminal),
}

export default agents