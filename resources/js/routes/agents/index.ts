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

const agents = {
    retire: Object.assign(retire, retire),
    stop: Object.assign(stop, stop),
    model: Object.assign(model, model),
    effort: Object.assign(effort, effort),
    switch: Object.assign(switchMethod, switchMethod),
}

export default agents