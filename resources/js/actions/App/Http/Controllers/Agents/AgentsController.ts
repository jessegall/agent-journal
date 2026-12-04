import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents'
*/
const AgentsController0d7e397564ddf1e4f5234d37d8bd0502 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AgentsController0d7e397564ddf1e4f5234d37d8bd0502.url(options),
    method: 'get',
})

AgentsController0d7e397564ddf1e4f5234d37d8bd0502.definition = {
    methods: ["get","head"],
    url: '/agents',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents'
*/
AgentsController0d7e397564ddf1e4f5234d37d8bd0502.url = (options?: RouteQueryOptions) => {
    return AgentsController0d7e397564ddf1e4f5234d37d8bd0502.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents'
*/
AgentsController0d7e397564ddf1e4f5234d37d8bd0502.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AgentsController0d7e397564ddf1e4f5234d37d8bd0502.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents'
*/
AgentsController0d7e397564ddf1e4f5234d37d8bd0502.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AgentsController0d7e397564ddf1e4f5234d37d8bd0502.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents'
*/
const AgentsController0d7e397564ddf1e4f5234d37d8bd0502Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentsController0d7e397564ddf1e4f5234d37d8bd0502.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents'
*/
AgentsController0d7e397564ddf1e4f5234d37d8bd0502Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentsController0d7e397564ddf1e4f5234d37d8bd0502.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents'
*/
AgentsController0d7e397564ddf1e4f5234d37d8bd0502Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentsController0d7e397564ddf1e4f5234d37d8bd0502.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

AgentsController0d7e397564ddf1e4f5234d37d8bd0502.form = AgentsController0d7e397564ddf1e4f5234d37d8bd0502Form
/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}'
*/
const AgentsController50f73b146f88f0eae35ee1cb418e6246 = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AgentsController50f73b146f88f0eae35ee1cb418e6246.url(args, options),
    method: 'get',
})

AgentsController50f73b146f88f0eae35ee1cb418e6246.definition = {
    methods: ["get","head"],
    url: '/agents/{agent}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}'
*/
AgentsController50f73b146f88f0eae35ee1cb418e6246.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return AgentsController50f73b146f88f0eae35ee1cb418e6246.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}'
*/
AgentsController50f73b146f88f0eae35ee1cb418e6246.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AgentsController50f73b146f88f0eae35ee1cb418e6246.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}'
*/
AgentsController50f73b146f88f0eae35ee1cb418e6246.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AgentsController50f73b146f88f0eae35ee1cb418e6246.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}'
*/
const AgentsController50f73b146f88f0eae35ee1cb418e6246Form = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentsController50f73b146f88f0eae35ee1cb418e6246.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}'
*/
AgentsController50f73b146f88f0eae35ee1cb418e6246Form.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentsController50f73b146f88f0eae35ee1cb418e6246.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}'
*/
AgentsController50f73b146f88f0eae35ee1cb418e6246Form.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentsController50f73b146f88f0eae35ee1cb418e6246.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

AgentsController50f73b146f88f0eae35ee1cb418e6246.form = AgentsController50f73b146f88f0eae35ee1cb418e6246Form
/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}/{tab}'
*/
const AgentsControllerf858d0cec09beb262f57ebbfc2d7a401 = (args: { agent: string | number, tab: string | number } | [agent: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AgentsControllerf858d0cec09beb262f57ebbfc2d7a401.url(args, options),
    method: 'get',
})

AgentsControllerf858d0cec09beb262f57ebbfc2d7a401.definition = {
    methods: ["get","head"],
    url: '/agents/{agent}/{tab}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}/{tab}'
*/
AgentsControllerf858d0cec09beb262f57ebbfc2d7a401.url = (args: { agent: string | number, tab: string | number } | [agent: string | number, tab: string | number ], options?: RouteQueryOptions) => {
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

    return AgentsControllerf858d0cec09beb262f57ebbfc2d7a401.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace('{tab}', parsedArgs.tab.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}/{tab}'
*/
AgentsControllerf858d0cec09beb262f57ebbfc2d7a401.get = (args: { agent: string | number, tab: string | number } | [agent: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: AgentsControllerf858d0cec09beb262f57ebbfc2d7a401.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}/{tab}'
*/
AgentsControllerf858d0cec09beb262f57ebbfc2d7a401.head = (args: { agent: string | number, tab: string | number } | [agent: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: AgentsControllerf858d0cec09beb262f57ebbfc2d7a401.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}/{tab}'
*/
const AgentsControllerf858d0cec09beb262f57ebbfc2d7a401Form = (args: { agent: string | number, tab: string | number } | [agent: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentsControllerf858d0cec09beb262f57ebbfc2d7a401.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}/{tab}'
*/
AgentsControllerf858d0cec09beb262f57ebbfc2d7a401Form.get = (args: { agent: string | number, tab: string | number } | [agent: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentsControllerf858d0cec09beb262f57ebbfc2d7a401.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Agents\AgentsController::__invoke
* @see Http/Controllers/Agents/AgentsController.php:16
* @route '/agents/{agent}/{tab}'
*/
AgentsControllerf858d0cec09beb262f57ebbfc2d7a401Form.head = (args: { agent: string | number, tab: string | number } | [agent: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: AgentsControllerf858d0cec09beb262f57ebbfc2d7a401.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

AgentsControllerf858d0cec09beb262f57ebbfc2d7a401.form = AgentsControllerf858d0cec09beb262f57ebbfc2d7a401Form

/**
* Multiple routes resolve to \App\Http\Controllers\Agents\AgentsController::AgentsController, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `AgentsController['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
const AgentsController = {
    '/agents': AgentsController0d7e397564ddf1e4f5234d37d8bd0502,
    '/agents/{agent}': AgentsController50f73b146f88f0eae35ee1cb418e6246,
    '/agents/{agent}/{tab}': AgentsControllerf858d0cec09beb262f57ebbfc2d7a401,
}

export default AgentsController