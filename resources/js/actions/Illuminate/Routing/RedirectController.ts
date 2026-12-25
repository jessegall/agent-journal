import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules'
*/
const RedirectController20e331f1c1a0df463f86305a40b59f54 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController20e331f1c1a0df463f86305a40b59f54.url(options),
    method: 'get',
})

RedirectController20e331f1c1a0df463f86305a40b59f54.definition = {
    methods: ["get","head","post","put","patch","delete","options","query"],
    url: '/rules',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options","query"]>

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules'
*/
RedirectController20e331f1c1a0df463f86305a40b59f54.url = (options?: RouteQueryOptions) => {
    return RedirectController20e331f1c1a0df463f86305a40b59f54.definition.url + queryParams(options)
}

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules'
*/
RedirectController20e331f1c1a0df463f86305a40b59f54.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectController20e331f1c1a0df463f86305a40b59f54.url(options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules'
*/
RedirectController20e331f1c1a0df463f86305a40b59f54.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RedirectController20e331f1c1a0df463f86305a40b59f54.url(options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules'
*/
RedirectController20e331f1c1a0df463f86305a40b59f54.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RedirectController20e331f1c1a0df463f86305a40b59f54.url(options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules'
*/
RedirectController20e331f1c1a0df463f86305a40b59f54.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: RedirectController20e331f1c1a0df463f86305a40b59f54.url(options),
    method: 'put',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules'
*/
RedirectController20e331f1c1a0df463f86305a40b59f54.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: RedirectController20e331f1c1a0df463f86305a40b59f54.url(options),
    method: 'patch',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules'
*/
RedirectController20e331f1c1a0df463f86305a40b59f54.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RedirectController20e331f1c1a0df463f86305a40b59f54.url(options),
    method: 'delete',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules'
*/
RedirectController20e331f1c1a0df463f86305a40b59f54.options = (options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: RedirectController20e331f1c1a0df463f86305a40b59f54.url(options),
    method: 'options',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules'
*/
RedirectController20e331f1c1a0df463f86305a40b59f54.query = (options?: RouteQueryOptions): RouteDefinition<'query'> => ({
    url: RedirectController20e331f1c1a0df463f86305a40b59f54.url(options),
    method: 'query',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules/{instruction}'
*/
const RedirectControllerf0eadd3bd796649543aa2f24ea18fe41 = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.url(args, options),
    method: 'get',
})

RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.definition = {
    methods: ["get","head","post","put","patch","delete","options","query"],
    url: '/rules/{instruction}',
} satisfies RouteDefinition<["get","head","post","put","patch","delete","options","query"]>

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules/{instruction}'
*/
RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.url = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { instruction: args }
    }

    if (Array.isArray(args)) {
        args = {
            instruction: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        instruction: args.instruction,
    }

    return RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.definition.url
            .replace('{instruction}', parsedArgs.instruction.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules/{instruction}'
*/
RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.get = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.url(args, options),
    method: 'get',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules/{instruction}'
*/
RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.head = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.url(args, options),
    method: 'head',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules/{instruction}'
*/
RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.post = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.url(args, options),
    method: 'post',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules/{instruction}'
*/
RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.put = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.url(args, options),
    method: 'put',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules/{instruction}'
*/
RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.patch = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.url(args, options),
    method: 'patch',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules/{instruction}'
*/
RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.delete = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.url(args, options),
    method: 'delete',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules/{instruction}'
*/
RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.options = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'options'> => ({
    url: RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.url(args, options),
    method: 'options',
})

/**
* @see \Illuminate\Routing\RedirectController::__invoke
* @route '/rules/{instruction}'
*/
RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.query = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'query'> => ({
    url: RedirectControllerf0eadd3bd796649543aa2f24ea18fe41.url(args, options),
    method: 'query',
})

/**
* Multiple routes resolve to \Illuminate\Routing\RedirectController::RedirectController, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `RedirectController['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
const RedirectController = {
    '/rules': RedirectController20e331f1c1a0df463f86305a40b59f54,
    '/rules/{instruction}': RedirectControllerf0eadd3bd796649543aa2f24ea18fe41,
}

export default RedirectController