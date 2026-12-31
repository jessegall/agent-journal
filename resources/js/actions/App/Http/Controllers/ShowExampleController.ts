import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults, validateParameters } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/tasks/{opened?}'
*/
const ShowExampleControllere849993c85171a03c77fd9e303ff8d16 = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowExampleControllere849993c85171a03c77fd9e303ff8d16.url(args, options),
    method: 'get',
})

ShowExampleControllere849993c85171a03c77fd9e303ff8d16.definition = {
    methods: ["get","head"],
    url: '/examples/tasks/{opened?}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/tasks/{opened?}'
*/
ShowExampleControllere849993c85171a03c77fd9e303ff8d16.url = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ShowExampleControllere849993c85171a03c77fd9e303ff8d16.definition.url
            .replace('{opened?}', parsedArgs.opened?.toString() ?? '')
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/tasks/{opened?}'
*/
ShowExampleControllere849993c85171a03c77fd9e303ff8d16.get = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowExampleControllere849993c85171a03c77fd9e303ff8d16.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/tasks/{opened?}'
*/
ShowExampleControllere849993c85171a03c77fd9e303ff8d16.head = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowExampleControllere849993c85171a03c77fd9e303ff8d16.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/plans/{opened?}'
*/
const ShowExampleControllerc8981ddec7bdb75f8b96c94ce7f255b4 = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowExampleControllerc8981ddec7bdb75f8b96c94ce7f255b4.url(args, options),
    method: 'get',
})

ShowExampleControllerc8981ddec7bdb75f8b96c94ce7f255b4.definition = {
    methods: ["get","head"],
    url: '/examples/plans/{opened?}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/plans/{opened?}'
*/
ShowExampleControllerc8981ddec7bdb75f8b96c94ce7f255b4.url = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ShowExampleControllerc8981ddec7bdb75f8b96c94ce7f255b4.definition.url
            .replace('{opened?}', parsedArgs.opened?.toString() ?? '')
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/plans/{opened?}'
*/
ShowExampleControllerc8981ddec7bdb75f8b96c94ce7f255b4.get = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowExampleControllerc8981ddec7bdb75f8b96c94ce7f255b4.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/plans/{opened?}'
*/
ShowExampleControllerc8981ddec7bdb75f8b96c94ce7f255b4.head = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowExampleControllerc8981ddec7bdb75f8b96c94ce7f255b4.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/automations/{opened?}'
*/
const ShowExampleController9d40d46816a0a592ab9db5c9c7b3bec3 = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowExampleController9d40d46816a0a592ab9db5c9c7b3bec3.url(args, options),
    method: 'get',
})

ShowExampleController9d40d46816a0a592ab9db5c9c7b3bec3.definition = {
    methods: ["get","head"],
    url: '/examples/automations/{opened?}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/automations/{opened?}'
*/
ShowExampleController9d40d46816a0a592ab9db5c9c7b3bec3.url = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ShowExampleController9d40d46816a0a592ab9db5c9c7b3bec3.definition.url
            .replace('{opened?}', parsedArgs.opened?.toString() ?? '')
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/automations/{opened?}'
*/
ShowExampleController9d40d46816a0a592ab9db5c9c7b3bec3.get = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowExampleController9d40d46816a0a592ab9db5c9c7b3bec3.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ShowExampleController::__invoke
* @route '/examples/automations/{opened?}'
*/
ShowExampleController9d40d46816a0a592ab9db5c9c7b3bec3.head = (args?: { opened?: string | number } | [opened: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowExampleController9d40d46816a0a592ab9db5c9c7b3bec3.url(args, options),
    method: 'head',
})

/**
* Multiple routes resolve to \App\Http\Controllers\ShowExampleController::ShowExampleController, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `ShowExampleController['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
const ShowExampleController = {
    '/examples/tasks/{opened?}': ShowExampleControllere849993c85171a03c77fd9e303ff8d16,
    '/examples/plans/{opened?}': ShowExampleControllerc8981ddec7bdb75f8b96c94ce7f255b4,
    '/examples/automations/{opened?}': ShowExampleController9d40d46816a0a592ab9db5c9c7b3bec3,
}

export default ShowExampleController