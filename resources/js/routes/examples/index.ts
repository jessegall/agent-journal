import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults, validateParameters } from './../../wayfinder'
/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/tasks/{opened?}'
*/
export const tasks = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: tasks.url(args, options),
    method: 'get',
})

tasks.definition = {
    methods: ["get","head"],
    url: '/examples/tasks/{opened?}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/tasks/{opened?}'
*/
tasks.url = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { opened: args }
    }

    if (Array.isArray(args)) {
        args = {
            opened: args[0],
        }
    }

    args = applyUrlDefaults(args)

    validateParameters(args, [
        "opened",
    ])

    const parsedArgs = {
        opened: args?.opened,
    }

    return tasks.definition.url
            .replace('{opened?}', parsedArgs.opened?.toString() ?? '')
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/tasks/{opened?}'
*/
tasks.get = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: tasks.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/tasks/{opened?}'
*/
tasks.head = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: tasks.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/plans/{opened?}'
*/
export const plans = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: plans.url(args, options),
    method: 'get',
})

plans.definition = {
    methods: ["get","head"],
    url: '/examples/plans/{opened?}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/plans/{opened?}'
*/
plans.url = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { opened: args }
    }

    if (Array.isArray(args)) {
        args = {
            opened: args[0],
        }
    }

    args = applyUrlDefaults(args)

    validateParameters(args, [
        "opened",
    ])

    const parsedArgs = {
        opened: args?.opened,
    }

    return plans.definition.url
            .replace('{opened?}', parsedArgs.opened?.toString() ?? '')
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/plans/{opened?}'
*/
plans.get = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: plans.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/plans/{opened?}'
*/
plans.head = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: plans.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/automations/{opened?}'
*/
export const automations = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: automations.url(args, options),
    method: 'get',
})

automations.definition = {
    methods: ["get","head"],
    url: '/examples/automations/{opened?}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/automations/{opened?}'
*/
automations.url = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { opened: args }
    }

    if (Array.isArray(args)) {
        args = {
            opened: args[0],
        }
    }

    args = applyUrlDefaults(args)

    validateParameters(args, [
        "opened",
    ])

    const parsedArgs = {
        opened: args?.opened,
    }

    return automations.definition.url
            .replace('{opened?}', parsedArgs.opened?.toString() ?? '')
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/automations/{opened?}'
*/
automations.get = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: automations.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/automations/{opened?}'
*/
automations.head = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: automations.url(args, options),
    method: 'head',
})

const examples = {
    tasks: Object.assign(tasks, tasks),
    plans: Object.assign(plans, plans),
    automations: Object.assign(automations, automations),
}

export default examples