import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Agents\RetireAgentController::__invoke
* @see Http/Controllers/Agents/RetireAgentController.php:21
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
* @see Http/Controllers/Agents/RetireAgentController.php:21
* @route '/agents/retire'
*/
retire.url = (options?: RouteQueryOptions) => {
    return retire.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\RetireAgentController::__invoke
* @see Http/Controllers/Agents/RetireAgentController.php:21
* @route '/agents/retire'
*/
retire.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retire.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\RetireAgentController::__invoke
* @see Http/Controllers/Agents/RetireAgentController.php:21
* @route '/agents/retire'
*/
const retireForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: retire.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\RetireAgentController::__invoke
* @see Http/Controllers/Agents/RetireAgentController.php:21
* @route '/agents/retire'
*/
retireForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: retire.url(options),
    method: 'post',
})

retire.form = retireForm

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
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
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents'
*/
list.url = (options?: RouteQueryOptions) => {
    return list.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents'
*/
list.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: list.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents'
*/
list.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: list.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents'
*/
const listForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents'
*/
listForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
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
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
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
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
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
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}'
*/
agent.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: agent.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}'
*/
agent.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: agent.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}'
*/
const agentForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: agent.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}'
*/
agentForm.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: agent.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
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
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}/{tab}'
*/
export const agentTab = (args: { agent: string | number, tab: string | number } | [agent: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: agentTab.url(args, options),
    method: 'get',
})

agentTab.definition = {
    methods: ["get","head"],
    url: '/agents/{agent}/{tab}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}/{tab}'
*/
agentTab.url = (args: { agent: string | number, tab: string | number } | [agent: string | number, tab: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            agent: args[0],
            tab: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        agent: args.agent,
        tab: args.tab,
    }

    return agentTab.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace('{tab}', parsedArgs.tab.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}/{tab}'
*/
agentTab.get = (args: { agent: string | number, tab: string | number } | [agent: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: agentTab.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}/{tab}'
*/
agentTab.head = (args: { agent: string | number, tab: string | number } | [agent: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: agentTab.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}/{tab}'
*/
const agentTabForm = (args: { agent: string | number, tab: string | number } | [agent: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: agentTab.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}/{tab}'
*/
agentTabForm.get = (args: { agent: string | number, tab: string | number } | [agent: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: agentTab.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}/{tab}'
*/
agentTabForm.head = (args: { agent: string | number, tab: string | number } | [agent: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: agentTab.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

agentTab.form = agentTabForm

/**
* @see \App\Http\Controllers\Agents\DeleteAgentController::__invoke
* @see Http/Controllers/Agents/DeleteAgentController.php:22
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
* @see Http/Controllers/Agents/DeleteAgentController.php:22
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
* @see Http/Controllers/Agents/DeleteAgentController.php:22
* @route '/agents/{agent}/delete'
*/
deleteMethod.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: deleteMethod.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\DeleteAgentController::__invoke
* @see Http/Controllers/Agents/DeleteAgentController.php:22
* @route '/agents/{agent}/delete'
*/
const deleteMethodForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: deleteMethod.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\DeleteAgentController::__invoke
* @see Http/Controllers/Agents/DeleteAgentController.php:22
* @route '/agents/{agent}/delete'
*/
deleteMethodForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: deleteMethod.url(args, options),
    method: 'post',
})

deleteMethod.form = deleteMethodForm

/**
* @see \App\Http\Controllers\Agents\StopAgentController::__invoke
* @see Http/Controllers/Agents/StopAgentController.php:19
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
* @see Http/Controllers/Agents/StopAgentController.php:19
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
* @see Http/Controllers/Agents/StopAgentController.php:19
* @route '/agents/{agent}/stop'
*/
stop.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: stop.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\StopAgentController::__invoke
* @see Http/Controllers/Agents/StopAgentController.php:19
* @route '/agents/{agent}/stop'
*/
const stopForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: stop.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\StopAgentController::__invoke
* @see Http/Controllers/Agents/StopAgentController.php:19
* @route '/agents/{agent}/stop'
*/
stopForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: stop.url(args, options),
    method: 'post',
})

stop.form = stopForm

/**
* @see \App\Http\Controllers\Agents\ChangeAgentModelController::__invoke
* @see Http/Controllers/Agents/ChangeAgentModelController.php:20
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
* @see Http/Controllers/Agents/ChangeAgentModelController.php:20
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
* @see Http/Controllers/Agents/ChangeAgentModelController.php:20
* @route '/agents/{agent}/model'
*/
model.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: model.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ChangeAgentModelController::__invoke
* @see Http/Controllers/Agents/ChangeAgentModelController.php:20
* @route '/agents/{agent}/model'
*/
const modelForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: model.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ChangeAgentModelController::__invoke
* @see Http/Controllers/Agents/ChangeAgentModelController.php:20
* @route '/agents/{agent}/model'
*/
modelForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: model.url(args, options),
    method: 'post',
})

model.form = modelForm

/**
* @see \App\Http\Controllers\Agents\ChangeAgentEffortController::__invoke
* @see Http/Controllers/Agents/ChangeAgentEffortController.php:20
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
* @see Http/Controllers/Agents/ChangeAgentEffortController.php:20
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
* @see Http/Controllers/Agents/ChangeAgentEffortController.php:20
* @route '/agents/{agent}/effort'
*/
effort.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: effort.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ChangeAgentEffortController::__invoke
* @see Http/Controllers/Agents/ChangeAgentEffortController.php:20
* @route '/agents/{agent}/effort'
*/
const effortForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: effort.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\ChangeAgentEffortController::__invoke
* @see Http/Controllers/Agents/ChangeAgentEffortController.php:20
* @route '/agents/{agent}/effort'
*/
effortForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: effort.url(args, options),
    method: 'post',
})

effort.form = effortForm

/**
* @see \App\Http\Controllers\Agents\SwitchAgentController::__invoke
* @see Http/Controllers/Agents/SwitchAgentController.php:17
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
* @see Http/Controllers/Agents/SwitchAgentController.php:17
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
* @see Http/Controllers/Agents/SwitchAgentController.php:17
* @route '/agents/{agent}/switch'
*/
switchMethod.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: switchMethod.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\SwitchAgentController::__invoke
* @see Http/Controllers/Agents/SwitchAgentController.php:17
* @route '/agents/{agent}/switch'
*/
const switchMethodForm = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: switchMethod.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Agents\SwitchAgentController::__invoke
* @see Http/Controllers/Agents/SwitchAgentController.php:17
* @route '/agents/{agent}/switch'
*/
switchMethodForm.post = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: switchMethod.url(args, options),
    method: 'post',
})

switchMethod.form = switchMethodForm

const agents = {
    retire: Object.assign(retire, retire),
    list: Object.assign(list, list),
    agent: Object.assign(agent, agent),
    agentTab: Object.assign(agentTab, agentTab),
    delete: Object.assign(deleteMethod, deleteMethod),
    stop: Object.assign(stop, stop),
    model: Object.assign(model, model),
    effort: Object.assign(effort, effort),
    switch: Object.assign(switchMethod, switchMethod),
}

export default agents