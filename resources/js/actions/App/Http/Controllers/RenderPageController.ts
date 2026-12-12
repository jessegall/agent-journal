import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/agents'
*/
const RenderPageController0d7e397564ddf1e4f5234d37d8bd0502 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController0d7e397564ddf1e4f5234d37d8bd0502.url(options),
    method: 'get',
})

RenderPageController0d7e397564ddf1e4f5234d37d8bd0502.definition = {
    methods: ["get","head"],
    url: '/agents',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/agents'
*/
RenderPageController0d7e397564ddf1e4f5234d37d8bd0502.url = (options?: RouteQueryOptions) => {
    return RenderPageController0d7e397564ddf1e4f5234d37d8bd0502.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/agents'
*/
RenderPageController0d7e397564ddf1e4f5234d37d8bd0502.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController0d7e397564ddf1e4f5234d37d8bd0502.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/agents'
*/
RenderPageController0d7e397564ddf1e4f5234d37d8bd0502.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController0d7e397564ddf1e4f5234d37d8bd0502.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/agents'
*/
const RenderPageController0d7e397564ddf1e4f5234d37d8bd0502Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController0d7e397564ddf1e4f5234d37d8bd0502.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/agents'
*/
RenderPageController0d7e397564ddf1e4f5234d37d8bd0502Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController0d7e397564ddf1e4f5234d37d8bd0502.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/agents'
*/
RenderPageController0d7e397564ddf1e4f5234d37d8bd0502Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController0d7e397564ddf1e4f5234d37d8bd0502.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController0d7e397564ddf1e4f5234d37d8bd0502.form = RenderPageController0d7e397564ddf1e4f5234d37d8bd0502Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/agents/{agent}'
*/
const RenderPageController50f73b146f88f0eae35ee1cb418e6246 = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController50f73b146f88f0eae35ee1cb418e6246.url(args, options),
    method: 'get',
})

RenderPageController50f73b146f88f0eae35ee1cb418e6246.definition = {
    methods: ["get","head"],
    url: '/agents/{agent}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/agents/{agent}'
*/
RenderPageController50f73b146f88f0eae35ee1cb418e6246.url = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RenderPageController50f73b146f88f0eae35ee1cb418e6246.definition.url
            .replace('{agent}', parsedArgs.agent.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/agents/{agent}'
*/
RenderPageController50f73b146f88f0eae35ee1cb418e6246.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController50f73b146f88f0eae35ee1cb418e6246.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/agents/{agent}'
*/
RenderPageController50f73b146f88f0eae35ee1cb418e6246.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController50f73b146f88f0eae35ee1cb418e6246.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/agents/{agent}'
*/
const RenderPageController50f73b146f88f0eae35ee1cb418e6246Form = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController50f73b146f88f0eae35ee1cb418e6246.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/agents/{agent}'
*/
RenderPageController50f73b146f88f0eae35ee1cb418e6246Form.get = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController50f73b146f88f0eae35ee1cb418e6246.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/agents/{agent}'
*/
RenderPageController50f73b146f88f0eae35ee1cb418e6246Form.head = (args: { agent: string | number } | [agent: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController50f73b146f88f0eae35ee1cb418e6246.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController50f73b146f88f0eae35ee1cb418e6246.form = RenderPageController50f73b146f88f0eae35ee1cb418e6246Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/accounts'
*/
const RenderPageController577f898b9efe99e2813f63fd231bd8c7 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController577f898b9efe99e2813f63fd231bd8c7.url(options),
    method: 'get',
})

RenderPageController577f898b9efe99e2813f63fd231bd8c7.definition = {
    methods: ["get","head"],
    url: '/accounts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/accounts'
*/
RenderPageController577f898b9efe99e2813f63fd231bd8c7.url = (options?: RouteQueryOptions) => {
    return RenderPageController577f898b9efe99e2813f63fd231bd8c7.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/accounts'
*/
RenderPageController577f898b9efe99e2813f63fd231bd8c7.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController577f898b9efe99e2813f63fd231bd8c7.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/accounts'
*/
RenderPageController577f898b9efe99e2813f63fd231bd8c7.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController577f898b9efe99e2813f63fd231bd8c7.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/accounts'
*/
const RenderPageController577f898b9efe99e2813f63fd231bd8c7Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController577f898b9efe99e2813f63fd231bd8c7.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/accounts'
*/
RenderPageController577f898b9efe99e2813f63fd231bd8c7Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController577f898b9efe99e2813f63fd231bd8c7.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/accounts'
*/
RenderPageController577f898b9efe99e2813f63fd231bd8c7Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController577f898b9efe99e2813f63fd231bd8c7.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController577f898b9efe99e2813f63fd231bd8c7.form = RenderPageController577f898b9efe99e2813f63fd231bd8c7Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes'
*/
const RenderPageController7b2eda49dbab55e777d154efbde5f8c5 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController7b2eda49dbab55e777d154efbde5f8c5.url(options),
    method: 'get',
})

RenderPageController7b2eda49dbab55e777d154efbde5f8c5.definition = {
    methods: ["get","head"],
    url: '/inboxes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes'
*/
RenderPageController7b2eda49dbab55e777d154efbde5f8c5.url = (options?: RouteQueryOptions) => {
    return RenderPageController7b2eda49dbab55e777d154efbde5f8c5.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes'
*/
RenderPageController7b2eda49dbab55e777d154efbde5f8c5.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController7b2eda49dbab55e777d154efbde5f8c5.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes'
*/
RenderPageController7b2eda49dbab55e777d154efbde5f8c5.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController7b2eda49dbab55e777d154efbde5f8c5.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes'
*/
const RenderPageController7b2eda49dbab55e777d154efbde5f8c5Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController7b2eda49dbab55e777d154efbde5f8c5.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes'
*/
RenderPageController7b2eda49dbab55e777d154efbde5f8c5Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController7b2eda49dbab55e777d154efbde5f8c5.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes'
*/
RenderPageController7b2eda49dbab55e777d154efbde5f8c5Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController7b2eda49dbab55e777d154efbde5f8c5.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController7b2eda49dbab55e777d154efbde5f8c5.form = RenderPageController7b2eda49dbab55e777d154efbde5f8c5Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes/{inbox}'
*/
const RenderPageController8a029ea37b546119e74bd8424e069293 = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController8a029ea37b546119e74bd8424e069293.url(args, options),
    method: 'get',
})

RenderPageController8a029ea37b546119e74bd8424e069293.definition = {
    methods: ["get","head"],
    url: '/inboxes/{inbox}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes/{inbox}'
*/
RenderPageController8a029ea37b546119e74bd8424e069293.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return RenderPageController8a029ea37b546119e74bd8424e069293.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes/{inbox}'
*/
RenderPageController8a029ea37b546119e74bd8424e069293.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController8a029ea37b546119e74bd8424e069293.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes/{inbox}'
*/
RenderPageController8a029ea37b546119e74bd8424e069293.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController8a029ea37b546119e74bd8424e069293.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes/{inbox}'
*/
const RenderPageController8a029ea37b546119e74bd8424e069293Form = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8a029ea37b546119e74bd8424e069293.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes/{inbox}'
*/
RenderPageController8a029ea37b546119e74bd8424e069293Form.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8a029ea37b546119e74bd8424e069293.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/inboxes/{inbox}'
*/
RenderPageController8a029ea37b546119e74bd8424e069293Form.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8a029ea37b546119e74bd8424e069293.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController8a029ea37b546119e74bd8424e069293.form = RenderPageController8a029ea37b546119e74bd8424e069293Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats'
*/
const RenderPageController0d958d3c255923e9dcb1e53539810c55 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController0d958d3c255923e9dcb1e53539810c55.url(options),
    method: 'get',
})

RenderPageController0d958d3c255923e9dcb1e53539810c55.definition = {
    methods: ["get","head"],
    url: '/chats',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats'
*/
RenderPageController0d958d3c255923e9dcb1e53539810c55.url = (options?: RouteQueryOptions) => {
    return RenderPageController0d958d3c255923e9dcb1e53539810c55.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats'
*/
RenderPageController0d958d3c255923e9dcb1e53539810c55.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController0d958d3c255923e9dcb1e53539810c55.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats'
*/
RenderPageController0d958d3c255923e9dcb1e53539810c55.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController0d958d3c255923e9dcb1e53539810c55.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats'
*/
const RenderPageController0d958d3c255923e9dcb1e53539810c55Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController0d958d3c255923e9dcb1e53539810c55.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats'
*/
RenderPageController0d958d3c255923e9dcb1e53539810c55Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController0d958d3c255923e9dcb1e53539810c55.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats'
*/
RenderPageController0d958d3c255923e9dcb1e53539810c55Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController0d958d3c255923e9dcb1e53539810c55.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController0d958d3c255923e9dcb1e53539810c55.form = RenderPageController0d958d3c255923e9dcb1e53539810c55Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/files'
*/
const RenderPageControllercf8038604388f6a9066b667c72667261 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllercf8038604388f6a9066b667c72667261.url(options),
    method: 'get',
})

RenderPageControllercf8038604388f6a9066b667c72667261.definition = {
    methods: ["get","head"],
    url: '/files',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/files'
*/
RenderPageControllercf8038604388f6a9066b667c72667261.url = (options?: RouteQueryOptions) => {
    return RenderPageControllercf8038604388f6a9066b667c72667261.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/files'
*/
RenderPageControllercf8038604388f6a9066b667c72667261.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllercf8038604388f6a9066b667c72667261.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/files'
*/
RenderPageControllercf8038604388f6a9066b667c72667261.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllercf8038604388f6a9066b667c72667261.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/files'
*/
const RenderPageControllercf8038604388f6a9066b667c72667261Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllercf8038604388f6a9066b667c72667261.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/files'
*/
RenderPageControllercf8038604388f6a9066b667c72667261Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllercf8038604388f6a9066b667c72667261.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/files'
*/
RenderPageControllercf8038604388f6a9066b667c72667261Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllercf8038604388f6a9066b667c72667261.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllercf8038604388f6a9066b667c72667261.form = RenderPageControllercf8038604388f6a9066b667c72667261Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/new'
*/
const RenderPageController8beedc4f25f7b92745906ae8c70fa222 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController8beedc4f25f7b92745906ae8c70fa222.url(options),
    method: 'get',
})

RenderPageController8beedc4f25f7b92745906ae8c70fa222.definition = {
    methods: ["get","head"],
    url: '/chats/new',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/new'
*/
RenderPageController8beedc4f25f7b92745906ae8c70fa222.url = (options?: RouteQueryOptions) => {
    return RenderPageController8beedc4f25f7b92745906ae8c70fa222.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/new'
*/
RenderPageController8beedc4f25f7b92745906ae8c70fa222.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController8beedc4f25f7b92745906ae8c70fa222.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/new'
*/
RenderPageController8beedc4f25f7b92745906ae8c70fa222.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController8beedc4f25f7b92745906ae8c70fa222.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/new'
*/
const RenderPageController8beedc4f25f7b92745906ae8c70fa222Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8beedc4f25f7b92745906ae8c70fa222.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/new'
*/
RenderPageController8beedc4f25f7b92745906ae8c70fa222Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8beedc4f25f7b92745906ae8c70fa222.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/new'
*/
RenderPageController8beedc4f25f7b92745906ae8c70fa222Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8beedc4f25f7b92745906ae8c70fa222.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController8beedc4f25f7b92745906ae8c70fa222.form = RenderPageController8beedc4f25f7b92745906ae8c70fa222Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}'
*/
const RenderPageController8cbd0cabef71d3c816e5861f9c63ffcc = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController8cbd0cabef71d3c816e5861f9c63ffcc.url(args, options),
    method: 'get',
})

RenderPageController8cbd0cabef71d3c816e5861f9c63ffcc.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}'
*/
RenderPageController8cbd0cabef71d3c816e5861f9c63ffcc.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return RenderPageController8cbd0cabef71d3c816e5861f9c63ffcc.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}'
*/
RenderPageController8cbd0cabef71d3c816e5861f9c63ffcc.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController8cbd0cabef71d3c816e5861f9c63ffcc.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}'
*/
RenderPageController8cbd0cabef71d3c816e5861f9c63ffcc.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController8cbd0cabef71d3c816e5861f9c63ffcc.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}'
*/
const RenderPageController8cbd0cabef71d3c816e5861f9c63ffccForm = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8cbd0cabef71d3c816e5861f9c63ffcc.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}'
*/
RenderPageController8cbd0cabef71d3c816e5861f9c63ffccForm.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8cbd0cabef71d3c816e5861f9c63ffcc.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}'
*/
RenderPageController8cbd0cabef71d3c816e5861f9c63ffccForm.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8cbd0cabef71d3c816e5861f9c63ffcc.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController8cbd0cabef71d3c816e5861f9c63ffcc.form = RenderPageController8cbd0cabef71d3c816e5861f9c63ffccForm
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/activity'
*/
const RenderPageControllerffe4c18f38ad8c8796c4c31b141f646c = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerffe4c18f38ad8c8796c4c31b141f646c.url(args, options),
    method: 'get',
})

RenderPageControllerffe4c18f38ad8c8796c4c31b141f646c.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/activity',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/activity'
*/
RenderPageControllerffe4c18f38ad8c8796c4c31b141f646c.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return RenderPageControllerffe4c18f38ad8c8796c4c31b141f646c.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/activity'
*/
RenderPageControllerffe4c18f38ad8c8796c4c31b141f646c.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerffe4c18f38ad8c8796c4c31b141f646c.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/activity'
*/
RenderPageControllerffe4c18f38ad8c8796c4c31b141f646c.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllerffe4c18f38ad8c8796c4c31b141f646c.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/activity'
*/
const RenderPageControllerffe4c18f38ad8c8796c4c31b141f646cForm = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerffe4c18f38ad8c8796c4c31b141f646c.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/activity'
*/
RenderPageControllerffe4c18f38ad8c8796c4c31b141f646cForm.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerffe4c18f38ad8c8796c4c31b141f646c.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/activity'
*/
RenderPageControllerffe4c18f38ad8c8796c4c31b141f646cForm.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerffe4c18f38ad8c8796c4c31b141f646c.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllerffe4c18f38ad8c8796c4c31b141f646c.form = RenderPageControllerffe4c18f38ad8c8796c4c31b141f646cForm
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/subagents'
*/
const RenderPageControllerba6289b7ea1c9bfcc18223f6e4d86ad7 = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerba6289b7ea1c9bfcc18223f6e4d86ad7.url(args, options),
    method: 'get',
})

RenderPageControllerba6289b7ea1c9bfcc18223f6e4d86ad7.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/subagents',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/subagents'
*/
RenderPageControllerba6289b7ea1c9bfcc18223f6e4d86ad7.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return RenderPageControllerba6289b7ea1c9bfcc18223f6e4d86ad7.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/subagents'
*/
RenderPageControllerba6289b7ea1c9bfcc18223f6e4d86ad7.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerba6289b7ea1c9bfcc18223f6e4d86ad7.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/subagents'
*/
RenderPageControllerba6289b7ea1c9bfcc18223f6e4d86ad7.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllerba6289b7ea1c9bfcc18223f6e4d86ad7.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/subagents'
*/
const RenderPageControllerba6289b7ea1c9bfcc18223f6e4d86ad7Form = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerba6289b7ea1c9bfcc18223f6e4d86ad7.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/subagents'
*/
RenderPageControllerba6289b7ea1c9bfcc18223f6e4d86ad7Form.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerba6289b7ea1c9bfcc18223f6e4d86ad7.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/subagents'
*/
RenderPageControllerba6289b7ea1c9bfcc18223f6e4d86ad7Form.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerba6289b7ea1c9bfcc18223f6e4d86ad7.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllerba6289b7ea1c9bfcc18223f6e4d86ad7.form = RenderPageControllerba6289b7ea1c9bfcc18223f6e4d86ad7Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/terminal'
*/
const RenderPageController6fb0feeb6b88c919b5f1c7f55e37f7d6 = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController6fb0feeb6b88c919b5f1c7f55e37f7d6.url(args, options),
    method: 'get',
})

RenderPageController6fb0feeb6b88c919b5f1c7f55e37f7d6.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/terminal',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/terminal'
*/
RenderPageController6fb0feeb6b88c919b5f1c7f55e37f7d6.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return RenderPageController6fb0feeb6b88c919b5f1c7f55e37f7d6.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/terminal'
*/
RenderPageController6fb0feeb6b88c919b5f1c7f55e37f7d6.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController6fb0feeb6b88c919b5f1c7f55e37f7d6.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/terminal'
*/
RenderPageController6fb0feeb6b88c919b5f1c7f55e37f7d6.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController6fb0feeb6b88c919b5f1c7f55e37f7d6.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/terminal'
*/
const RenderPageController6fb0feeb6b88c919b5f1c7f55e37f7d6Form = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController6fb0feeb6b88c919b5f1c7f55e37f7d6.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/terminal'
*/
RenderPageController6fb0feeb6b88c919b5f1c7f55e37f7d6Form.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController6fb0feeb6b88c919b5f1c7f55e37f7d6.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/terminal'
*/
RenderPageController6fb0feeb6b88c919b5f1c7f55e37f7d6Form.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController6fb0feeb6b88c919b5f1c7f55e37f7d6.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController6fb0feeb6b88c919b5f1c7f55e37f7d6.form = RenderPageController6fb0feeb6b88c919b5f1c7f55e37f7d6Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/file-edits'
*/
const RenderPageController712217f8c4082c05510ce9fc26137842 = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController712217f8c4082c05510ce9fc26137842.url(args, options),
    method: 'get',
})

RenderPageController712217f8c4082c05510ce9fc26137842.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/file-edits',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/file-edits'
*/
RenderPageController712217f8c4082c05510ce9fc26137842.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return RenderPageController712217f8c4082c05510ce9fc26137842.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/file-edits'
*/
RenderPageController712217f8c4082c05510ce9fc26137842.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController712217f8c4082c05510ce9fc26137842.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/file-edits'
*/
RenderPageController712217f8c4082c05510ce9fc26137842.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController712217f8c4082c05510ce9fc26137842.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/file-edits'
*/
const RenderPageController712217f8c4082c05510ce9fc26137842Form = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController712217f8c4082c05510ce9fc26137842.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/file-edits'
*/
RenderPageController712217f8c4082c05510ce9fc26137842Form.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController712217f8c4082c05510ce9fc26137842.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/chats/{inbox}/file-edits'
*/
RenderPageController712217f8c4082c05510ce9fc26137842Form.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController712217f8c4082c05510ce9fc26137842.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController712217f8c4082c05510ce9fc26137842.form = RenderPageController712217f8c4082c05510ce9fc26137842Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks'
*/
const RenderPageControlleraefb1b9af2c8d8e723708dc6f7e19610 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControlleraefb1b9af2c8d8e723708dc6f7e19610.url(options),
    method: 'get',
})

RenderPageControlleraefb1b9af2c8d8e723708dc6f7e19610.definition = {
    methods: ["get","head"],
    url: '/tasks',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks'
*/
RenderPageControlleraefb1b9af2c8d8e723708dc6f7e19610.url = (options?: RouteQueryOptions) => {
    return RenderPageControlleraefb1b9af2c8d8e723708dc6f7e19610.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks'
*/
RenderPageControlleraefb1b9af2c8d8e723708dc6f7e19610.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControlleraefb1b9af2c8d8e723708dc6f7e19610.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks'
*/
RenderPageControlleraefb1b9af2c8d8e723708dc6f7e19610.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControlleraefb1b9af2c8d8e723708dc6f7e19610.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks'
*/
const RenderPageControlleraefb1b9af2c8d8e723708dc6f7e19610Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControlleraefb1b9af2c8d8e723708dc6f7e19610.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks'
*/
RenderPageControlleraefb1b9af2c8d8e723708dc6f7e19610Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControlleraefb1b9af2c8d8e723708dc6f7e19610.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks'
*/
RenderPageControlleraefb1b9af2c8d8e723708dc6f7e19610Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControlleraefb1b9af2c8d8e723708dc6f7e19610.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControlleraefb1b9af2c8d8e723708dc6f7e19610.form = RenderPageControlleraefb1b9af2c8d8e723708dc6f7e19610Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks/{task}'
*/
const RenderPageControllera9210b42b2fb5ac9933186a51e3242ee = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllera9210b42b2fb5ac9933186a51e3242ee.url(args, options),
    method: 'get',
})

RenderPageControllera9210b42b2fb5ac9933186a51e3242ee.definition = {
    methods: ["get","head"],
    url: '/tasks/{task}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks/{task}'
*/
RenderPageControllera9210b42b2fb5ac9933186a51e3242ee.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { task: args }
    }

    if (Array.isArray(args)) {
        args = {
            task: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        task: args.task,
    }

    return RenderPageControllera9210b42b2fb5ac9933186a51e3242ee.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks/{task}'
*/
RenderPageControllera9210b42b2fb5ac9933186a51e3242ee.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllera9210b42b2fb5ac9933186a51e3242ee.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks/{task}'
*/
RenderPageControllera9210b42b2fb5ac9933186a51e3242ee.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllera9210b42b2fb5ac9933186a51e3242ee.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks/{task}'
*/
const RenderPageControllera9210b42b2fb5ac9933186a51e3242eeForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllera9210b42b2fb5ac9933186a51e3242ee.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks/{task}'
*/
RenderPageControllera9210b42b2fb5ac9933186a51e3242eeForm.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllera9210b42b2fb5ac9933186a51e3242ee.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks/{task}'
*/
RenderPageControllera9210b42b2fb5ac9933186a51e3242eeForm.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllera9210b42b2fb5ac9933186a51e3242ee.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllera9210b42b2fb5ac9933186a51e3242ee.form = RenderPageControllera9210b42b2fb5ac9933186a51e3242eeForm
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks/actors/{actor}'
*/
const RenderPageController68b5ec8ec5f522e3420ee277c189a25a = (args: { actor: string | number } | [actor: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController68b5ec8ec5f522e3420ee277c189a25a.url(args, options),
    method: 'get',
})

RenderPageController68b5ec8ec5f522e3420ee277c189a25a.definition = {
    methods: ["get","head"],
    url: '/tasks/actors/{actor}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks/actors/{actor}'
*/
RenderPageController68b5ec8ec5f522e3420ee277c189a25a.url = (args: { actor: string | number } | [actor: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { actor: args }
    }

    if (Array.isArray(args)) {
        args = {
            actor: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        actor: args.actor,
    }

    return RenderPageController68b5ec8ec5f522e3420ee277c189a25a.definition.url
            .replace('{actor}', parsedArgs.actor.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks/actors/{actor}'
*/
RenderPageController68b5ec8ec5f522e3420ee277c189a25a.get = (args: { actor: string | number } | [actor: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController68b5ec8ec5f522e3420ee277c189a25a.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks/actors/{actor}'
*/
RenderPageController68b5ec8ec5f522e3420ee277c189a25a.head = (args: { actor: string | number } | [actor: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController68b5ec8ec5f522e3420ee277c189a25a.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks/actors/{actor}'
*/
const RenderPageController68b5ec8ec5f522e3420ee277c189a25aForm = (args: { actor: string | number } | [actor: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController68b5ec8ec5f522e3420ee277c189a25a.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks/actors/{actor}'
*/
RenderPageController68b5ec8ec5f522e3420ee277c189a25aForm.get = (args: { actor: string | number } | [actor: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController68b5ec8ec5f522e3420ee277c189a25a.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/tasks/actors/{actor}'
*/
RenderPageController68b5ec8ec5f522e3420ee277c189a25aForm.head = (args: { actor: string | number } | [actor: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController68b5ec8ec5f522e3420ee277c189a25a.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController68b5ec8ec5f522e3420ee277c189a25a.form = RenderPageController68b5ec8ec5f522e3420ee277c189a25aForm
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/plans'
*/
const RenderPageController83d848119eb8adb7b24b034fc479d558 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController83d848119eb8adb7b24b034fc479d558.url(options),
    method: 'get',
})

RenderPageController83d848119eb8adb7b24b034fc479d558.definition = {
    methods: ["get","head"],
    url: '/plans',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/plans'
*/
RenderPageController83d848119eb8adb7b24b034fc479d558.url = (options?: RouteQueryOptions) => {
    return RenderPageController83d848119eb8adb7b24b034fc479d558.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/plans'
*/
RenderPageController83d848119eb8adb7b24b034fc479d558.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController83d848119eb8adb7b24b034fc479d558.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/plans'
*/
RenderPageController83d848119eb8adb7b24b034fc479d558.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController83d848119eb8adb7b24b034fc479d558.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/plans'
*/
const RenderPageController83d848119eb8adb7b24b034fc479d558Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController83d848119eb8adb7b24b034fc479d558.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/plans'
*/
RenderPageController83d848119eb8adb7b24b034fc479d558Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController83d848119eb8adb7b24b034fc479d558.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/plans'
*/
RenderPageController83d848119eb8adb7b24b034fc479d558Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController83d848119eb8adb7b24b034fc479d558.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController83d848119eb8adb7b24b034fc479d558.form = RenderPageController83d848119eb8adb7b24b034fc479d558Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/plans/{plan}'
*/
const RenderPageControllera4c970029289c363c5033645c6099fac = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllera4c970029289c363c5033645c6099fac.url(args, options),
    method: 'get',
})

RenderPageControllera4c970029289c363c5033645c6099fac.definition = {
    methods: ["get","head"],
    url: '/plans/{plan}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/plans/{plan}'
*/
RenderPageControllera4c970029289c363c5033645c6099fac.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { plan: args }
    }

    if (Array.isArray(args)) {
        args = {
            plan: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        plan: args.plan,
    }

    return RenderPageControllera4c970029289c363c5033645c6099fac.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/plans/{plan}'
*/
RenderPageControllera4c970029289c363c5033645c6099fac.get = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllera4c970029289c363c5033645c6099fac.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/plans/{plan}'
*/
RenderPageControllera4c970029289c363c5033645c6099fac.head = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllera4c970029289c363c5033645c6099fac.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/plans/{plan}'
*/
const RenderPageControllera4c970029289c363c5033645c6099facForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllera4c970029289c363c5033645c6099fac.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/plans/{plan}'
*/
RenderPageControllera4c970029289c363c5033645c6099facForm.get = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllera4c970029289c363c5033645c6099fac.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/plans/{plan}'
*/
RenderPageControllera4c970029289c363c5033645c6099facForm.head = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllera4c970029289c363c5033645c6099fac.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllera4c970029289c363c5033645c6099fac.form = RenderPageControllera4c970029289c363c5033645c6099facForm
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/rules'
*/
const RenderPageController20e331f1c1a0df463f86305a40b59f54 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController20e331f1c1a0df463f86305a40b59f54.url(options),
    method: 'get',
})

RenderPageController20e331f1c1a0df463f86305a40b59f54.definition = {
    methods: ["get","head"],
    url: '/rules',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/rules'
*/
RenderPageController20e331f1c1a0df463f86305a40b59f54.url = (options?: RouteQueryOptions) => {
    return RenderPageController20e331f1c1a0df463f86305a40b59f54.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/rules'
*/
RenderPageController20e331f1c1a0df463f86305a40b59f54.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController20e331f1c1a0df463f86305a40b59f54.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/rules'
*/
RenderPageController20e331f1c1a0df463f86305a40b59f54.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController20e331f1c1a0df463f86305a40b59f54.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/rules'
*/
const RenderPageController20e331f1c1a0df463f86305a40b59f54Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController20e331f1c1a0df463f86305a40b59f54.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/rules'
*/
RenderPageController20e331f1c1a0df463f86305a40b59f54Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController20e331f1c1a0df463f86305a40b59f54.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/rules'
*/
RenderPageController20e331f1c1a0df463f86305a40b59f54Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController20e331f1c1a0df463f86305a40b59f54.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController20e331f1c1a0df463f86305a40b59f54.form = RenderPageController20e331f1c1a0df463f86305a40b59f54Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/rules/{rule}'
*/
const RenderPageControllerccda14571d197a94a30496bf413fa222 = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerccda14571d197a94a30496bf413fa222.url(args, options),
    method: 'get',
})

RenderPageControllerccda14571d197a94a30496bf413fa222.definition = {
    methods: ["get","head"],
    url: '/rules/{rule}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/rules/{rule}'
*/
RenderPageControllerccda14571d197a94a30496bf413fa222.url = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { rule: args }
    }

    if (Array.isArray(args)) {
        args = {
            rule: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        rule: args.rule,
    }

    return RenderPageControllerccda14571d197a94a30496bf413fa222.definition.url
            .replace('{rule}', parsedArgs.rule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/rules/{rule}'
*/
RenderPageControllerccda14571d197a94a30496bf413fa222.get = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerccda14571d197a94a30496bf413fa222.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/rules/{rule}'
*/
RenderPageControllerccda14571d197a94a30496bf413fa222.head = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllerccda14571d197a94a30496bf413fa222.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/rules/{rule}'
*/
const RenderPageControllerccda14571d197a94a30496bf413fa222Form = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerccda14571d197a94a30496bf413fa222.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/rules/{rule}'
*/
RenderPageControllerccda14571d197a94a30496bf413fa222Form.get = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerccda14571d197a94a30496bf413fa222.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/rules/{rule}'
*/
RenderPageControllerccda14571d197a94a30496bf413fa222Form.head = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerccda14571d197a94a30496bf413fa222.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllerccda14571d197a94a30496bf413fa222.form = RenderPageControllerccda14571d197a94a30496bf413fa222Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/notifications'
*/
const RenderPageControllerd3f40fab60887a2723ab34bfa72648a2 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerd3f40fab60887a2723ab34bfa72648a2.url(options),
    method: 'get',
})

RenderPageControllerd3f40fab60887a2723ab34bfa72648a2.definition = {
    methods: ["get","head"],
    url: '/notifications',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/notifications'
*/
RenderPageControllerd3f40fab60887a2723ab34bfa72648a2.url = (options?: RouteQueryOptions) => {
    return RenderPageControllerd3f40fab60887a2723ab34bfa72648a2.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/notifications'
*/
RenderPageControllerd3f40fab60887a2723ab34bfa72648a2.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerd3f40fab60887a2723ab34bfa72648a2.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/notifications'
*/
RenderPageControllerd3f40fab60887a2723ab34bfa72648a2.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllerd3f40fab60887a2723ab34bfa72648a2.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/notifications'
*/
const RenderPageControllerd3f40fab60887a2723ab34bfa72648a2Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerd3f40fab60887a2723ab34bfa72648a2.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/notifications'
*/
RenderPageControllerd3f40fab60887a2723ab34bfa72648a2Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerd3f40fab60887a2723ab34bfa72648a2.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/notifications'
*/
RenderPageControllerd3f40fab60887a2723ab34bfa72648a2Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerd3f40fab60887a2723ab34bfa72648a2.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllerd3f40fab60887a2723ab34bfa72648a2.form = RenderPageControllerd3f40fab60887a2723ab34bfa72648a2Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/notifications/{notification}'
*/
const RenderPageController5450d3a7178b59f1a6789239cdf277dd = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController5450d3a7178b59f1a6789239cdf277dd.url(args, options),
    method: 'get',
})

RenderPageController5450d3a7178b59f1a6789239cdf277dd.definition = {
    methods: ["get","head"],
    url: '/notifications/{notification}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/notifications/{notification}'
*/
RenderPageController5450d3a7178b59f1a6789239cdf277dd.url = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { notification: args }
    }

    if (Array.isArray(args)) {
        args = {
            notification: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        notification: args.notification,
    }

    return RenderPageController5450d3a7178b59f1a6789239cdf277dd.definition.url
            .replace('{notification}', parsedArgs.notification.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/notifications/{notification}'
*/
RenderPageController5450d3a7178b59f1a6789239cdf277dd.get = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController5450d3a7178b59f1a6789239cdf277dd.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/notifications/{notification}'
*/
RenderPageController5450d3a7178b59f1a6789239cdf277dd.head = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController5450d3a7178b59f1a6789239cdf277dd.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/notifications/{notification}'
*/
const RenderPageController5450d3a7178b59f1a6789239cdf277ddForm = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController5450d3a7178b59f1a6789239cdf277dd.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/notifications/{notification}'
*/
RenderPageController5450d3a7178b59f1a6789239cdf277ddForm.get = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController5450d3a7178b59f1a6789239cdf277dd.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/notifications/{notification}'
*/
RenderPageController5450d3a7178b59f1a6789239cdf277ddForm.head = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController5450d3a7178b59f1a6789239cdf277dd.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController5450d3a7178b59f1a6789239cdf277dd.form = RenderPageController5450d3a7178b59f1a6789239cdf277ddForm
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connect'
*/
const RenderPageController41b1c8e4b68b40ed629b8c9007c07da6 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController41b1c8e4b68b40ed629b8c9007c07da6.url(options),
    method: 'get',
})

RenderPageController41b1c8e4b68b40ed629b8c9007c07da6.definition = {
    methods: ["get","head"],
    url: '/setup/connect',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connect'
*/
RenderPageController41b1c8e4b68b40ed629b8c9007c07da6.url = (options?: RouteQueryOptions) => {
    return RenderPageController41b1c8e4b68b40ed629b8c9007c07da6.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connect'
*/
RenderPageController41b1c8e4b68b40ed629b8c9007c07da6.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController41b1c8e4b68b40ed629b8c9007c07da6.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connect'
*/
RenderPageController41b1c8e4b68b40ed629b8c9007c07da6.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController41b1c8e4b68b40ed629b8c9007c07da6.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connect'
*/
const RenderPageController41b1c8e4b68b40ed629b8c9007c07da6Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController41b1c8e4b68b40ed629b8c9007c07da6.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connect'
*/
RenderPageController41b1c8e4b68b40ed629b8c9007c07da6Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController41b1c8e4b68b40ed629b8c9007c07da6.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connect'
*/
RenderPageController41b1c8e4b68b40ed629b8c9007c07da6Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController41b1c8e4b68b40ed629b8c9007c07da6.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController41b1c8e4b68b40ed629b8c9007c07da6.form = RenderPageController41b1c8e4b68b40ed629b8c9007c07da6Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/folder'
*/
const RenderPageController8ef2bd6268bbb00f3409f831a3caf365 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController8ef2bd6268bbb00f3409f831a3caf365.url(options),
    method: 'get',
})

RenderPageController8ef2bd6268bbb00f3409f831a3caf365.definition = {
    methods: ["get","head"],
    url: '/setup/folder',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/folder'
*/
RenderPageController8ef2bd6268bbb00f3409f831a3caf365.url = (options?: RouteQueryOptions) => {
    return RenderPageController8ef2bd6268bbb00f3409f831a3caf365.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/folder'
*/
RenderPageController8ef2bd6268bbb00f3409f831a3caf365.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController8ef2bd6268bbb00f3409f831a3caf365.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/folder'
*/
RenderPageController8ef2bd6268bbb00f3409f831a3caf365.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController8ef2bd6268bbb00f3409f831a3caf365.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/folder'
*/
const RenderPageController8ef2bd6268bbb00f3409f831a3caf365Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8ef2bd6268bbb00f3409f831a3caf365.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/folder'
*/
RenderPageController8ef2bd6268bbb00f3409f831a3caf365Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8ef2bd6268bbb00f3409f831a3caf365.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/folder'
*/
RenderPageController8ef2bd6268bbb00f3409f831a3caf365Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8ef2bd6268bbb00f3409f831a3caf365.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController8ef2bd6268bbb00f3409f831a3caf365.form = RenderPageController8ef2bd6268bbb00f3409f831a3caf365Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/local'
*/
const RenderPageControllerd54103e1b24d1bed6c4804e8ceb15a78 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerd54103e1b24d1bed6c4804e8ceb15a78.url(options),
    method: 'get',
})

RenderPageControllerd54103e1b24d1bed6c4804e8ceb15a78.definition = {
    methods: ["get","head"],
    url: '/setup/local',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/local'
*/
RenderPageControllerd54103e1b24d1bed6c4804e8ceb15a78.url = (options?: RouteQueryOptions) => {
    return RenderPageControllerd54103e1b24d1bed6c4804e8ceb15a78.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/local'
*/
RenderPageControllerd54103e1b24d1bed6c4804e8ceb15a78.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerd54103e1b24d1bed6c4804e8ceb15a78.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/local'
*/
RenderPageControllerd54103e1b24d1bed6c4804e8ceb15a78.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllerd54103e1b24d1bed6c4804e8ceb15a78.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/local'
*/
const RenderPageControllerd54103e1b24d1bed6c4804e8ceb15a78Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerd54103e1b24d1bed6c4804e8ceb15a78.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/local'
*/
RenderPageControllerd54103e1b24d1bed6c4804e8ceb15a78Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerd54103e1b24d1bed6c4804e8ceb15a78.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/local'
*/
RenderPageControllerd54103e1b24d1bed6c4804e8ceb15a78Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerd54103e1b24d1bed6c4804e8ceb15a78.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllerd54103e1b24d1bed6c4804e8ceb15a78.form = RenderPageControllerd54103e1b24d1bed6c4804e8ceb15a78Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connected'
*/
const RenderPageControllera1cb6fce4028685d1382f76d72629fb8 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllera1cb6fce4028685d1382f76d72629fb8.url(options),
    method: 'get',
})

RenderPageControllera1cb6fce4028685d1382f76d72629fb8.definition = {
    methods: ["get","head"],
    url: '/setup/connected',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connected'
*/
RenderPageControllera1cb6fce4028685d1382f76d72629fb8.url = (options?: RouteQueryOptions) => {
    return RenderPageControllera1cb6fce4028685d1382f76d72629fb8.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connected'
*/
RenderPageControllera1cb6fce4028685d1382f76d72629fb8.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllera1cb6fce4028685d1382f76d72629fb8.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connected'
*/
RenderPageControllera1cb6fce4028685d1382f76d72629fb8.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllera1cb6fce4028685d1382f76d72629fb8.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connected'
*/
const RenderPageControllera1cb6fce4028685d1382f76d72629fb8Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllera1cb6fce4028685d1382f76d72629fb8.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connected'
*/
RenderPageControllera1cb6fce4028685d1382f76d72629fb8Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllera1cb6fce4028685d1382f76d72629fb8.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/connected'
*/
RenderPageControllera1cb6fce4028685d1382f76d72629fb8Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllera1cb6fce4028685d1382f76d72629fb8.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllera1cb6fce4028685d1382f76d72629fb8.form = RenderPageControllera1cb6fce4028685d1382f76d72629fb8Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/ready'
*/
const RenderPageControllerf3f5e28bb4f01dd9a0fdffe051804222 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerf3f5e28bb4f01dd9a0fdffe051804222.url(options),
    method: 'get',
})

RenderPageControllerf3f5e28bb4f01dd9a0fdffe051804222.definition = {
    methods: ["get","head"],
    url: '/setup/ready',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/ready'
*/
RenderPageControllerf3f5e28bb4f01dd9a0fdffe051804222.url = (options?: RouteQueryOptions) => {
    return RenderPageControllerf3f5e28bb4f01dd9a0fdffe051804222.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/ready'
*/
RenderPageControllerf3f5e28bb4f01dd9a0fdffe051804222.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerf3f5e28bb4f01dd9a0fdffe051804222.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/ready'
*/
RenderPageControllerf3f5e28bb4f01dd9a0fdffe051804222.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllerf3f5e28bb4f01dd9a0fdffe051804222.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/ready'
*/
const RenderPageControllerf3f5e28bb4f01dd9a0fdffe051804222Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerf3f5e28bb4f01dd9a0fdffe051804222.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/ready'
*/
RenderPageControllerf3f5e28bb4f01dd9a0fdffe051804222Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerf3f5e28bb4f01dd9a0fdffe051804222.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/ready'
*/
RenderPageControllerf3f5e28bb4f01dd9a0fdffe051804222Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerf3f5e28bb4f01dd9a0fdffe051804222.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllerf3f5e28bb4f01dd9a0fdffe051804222.form = RenderPageControllerf3f5e28bb4f01dd9a0fdffe051804222Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects'
*/
const RenderPageController8f35706c95c06c991312479b995e49d2 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController8f35706c95c06c991312479b995e49d2.url(options),
    method: 'get',
})

RenderPageController8f35706c95c06c991312479b995e49d2.definition = {
    methods: ["get","head"],
    url: '/projects',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects'
*/
RenderPageController8f35706c95c06c991312479b995e49d2.url = (options?: RouteQueryOptions) => {
    return RenderPageController8f35706c95c06c991312479b995e49d2.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects'
*/
RenderPageController8f35706c95c06c991312479b995e49d2.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController8f35706c95c06c991312479b995e49d2.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects'
*/
RenderPageController8f35706c95c06c991312479b995e49d2.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController8f35706c95c06c991312479b995e49d2.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects'
*/
const RenderPageController8f35706c95c06c991312479b995e49d2Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8f35706c95c06c991312479b995e49d2.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects'
*/
RenderPageController8f35706c95c06c991312479b995e49d2Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8f35706c95c06c991312479b995e49d2.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects'
*/
RenderPageController8f35706c95c06c991312479b995e49d2Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8f35706c95c06c991312479b995e49d2.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController8f35706c95c06c991312479b995e49d2.form = RenderPageController8f35706c95c06c991312479b995e49d2Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects/{project}'
*/
const RenderPageController506e97b57d862c7a6e6006aa3bd3e3f3 = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController506e97b57d862c7a6e6006aa3bd3e3f3.url(args, options),
    method: 'get',
})

RenderPageController506e97b57d862c7a6e6006aa3bd3e3f3.definition = {
    methods: ["get","head"],
    url: '/projects/{project}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects/{project}'
*/
RenderPageController506e97b57d862c7a6e6006aa3bd3e3f3.url = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { project: args }
    }

    if (Array.isArray(args)) {
        args = {
            project: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        project: args.project,
    }

    return RenderPageController506e97b57d862c7a6e6006aa3bd3e3f3.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects/{project}'
*/
RenderPageController506e97b57d862c7a6e6006aa3bd3e3f3.get = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController506e97b57d862c7a6e6006aa3bd3e3f3.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects/{project}'
*/
RenderPageController506e97b57d862c7a6e6006aa3bd3e3f3.head = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController506e97b57d862c7a6e6006aa3bd3e3f3.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects/{project}'
*/
const RenderPageController506e97b57d862c7a6e6006aa3bd3e3f3Form = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController506e97b57d862c7a6e6006aa3bd3e3f3.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects/{project}'
*/
RenderPageController506e97b57d862c7a6e6006aa3bd3e3f3Form.get = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController506e97b57d862c7a6e6006aa3bd3e3f3.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects/{project}'
*/
RenderPageController506e97b57d862c7a6e6006aa3bd3e3f3Form.head = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController506e97b57d862c7a6e6006aa3bd3e3f3.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController506e97b57d862c7a6e6006aa3bd3e3f3.form = RenderPageController506e97b57d862c7a6e6006aa3bd3e3f3Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations'
*/
const RenderPageControllercd5d4833a70af27fab980be503914f72 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllercd5d4833a70af27fab980be503914f72.url(options),
    method: 'get',
})

RenderPageControllercd5d4833a70af27fab980be503914f72.definition = {
    methods: ["get","head"],
    url: '/integrations',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations'
*/
RenderPageControllercd5d4833a70af27fab980be503914f72.url = (options?: RouteQueryOptions) => {
    return RenderPageControllercd5d4833a70af27fab980be503914f72.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations'
*/
RenderPageControllercd5d4833a70af27fab980be503914f72.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllercd5d4833a70af27fab980be503914f72.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations'
*/
RenderPageControllercd5d4833a70af27fab980be503914f72.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllercd5d4833a70af27fab980be503914f72.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations'
*/
const RenderPageControllercd5d4833a70af27fab980be503914f72Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllercd5d4833a70af27fab980be503914f72.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations'
*/
RenderPageControllercd5d4833a70af27fab980be503914f72Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllercd5d4833a70af27fab980be503914f72.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations'
*/
RenderPageControllercd5d4833a70af27fab980be503914f72Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllercd5d4833a70af27fab980be503914f72.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllercd5d4833a70af27fab980be503914f72.form = RenderPageControllercd5d4833a70af27fab980be503914f72Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations/{integration}'
*/
const RenderPageControllerb8747c9ce612cefc7609a1ef6061afe1 = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerb8747c9ce612cefc7609a1ef6061afe1.url(args, options),
    method: 'get',
})

RenderPageControllerb8747c9ce612cefc7609a1ef6061afe1.definition = {
    methods: ["get","head"],
    url: '/integrations/{integration}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations/{integration}'
*/
RenderPageControllerb8747c9ce612cefc7609a1ef6061afe1.url = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { integration: args }
    }

    if (Array.isArray(args)) {
        args = {
            integration: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        integration: args.integration,
    }

    return RenderPageControllerb8747c9ce612cefc7609a1ef6061afe1.definition.url
            .replace('{integration}', parsedArgs.integration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations/{integration}'
*/
RenderPageControllerb8747c9ce612cefc7609a1ef6061afe1.get = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerb8747c9ce612cefc7609a1ef6061afe1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations/{integration}'
*/
RenderPageControllerb8747c9ce612cefc7609a1ef6061afe1.head = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllerb8747c9ce612cefc7609a1ef6061afe1.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations/{integration}'
*/
const RenderPageControllerb8747c9ce612cefc7609a1ef6061afe1Form = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerb8747c9ce612cefc7609a1ef6061afe1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations/{integration}'
*/
RenderPageControllerb8747c9ce612cefc7609a1ef6061afe1Form.get = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerb8747c9ce612cefc7609a1ef6061afe1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/integrations/{integration}'
*/
RenderPageControllerb8747c9ce612cefc7609a1ef6061afe1Form.head = (args: { integration: string | number } | [integration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerb8747c9ce612cefc7609a1ef6061afe1.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllerb8747c9ce612cefc7609a1ef6061afe1.form = RenderPageControllerb8747c9ce612cefc7609a1ef6061afe1Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github'
*/
const RenderPageController35144e75d0ac58218b89ea2dc690ea14 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController35144e75d0ac58218b89ea2dc690ea14.url(options),
    method: 'get',
})

RenderPageController35144e75d0ac58218b89ea2dc690ea14.definition = {
    methods: ["get","head"],
    url: '/setup/github',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github'
*/
RenderPageController35144e75d0ac58218b89ea2dc690ea14.url = (options?: RouteQueryOptions) => {
    return RenderPageController35144e75d0ac58218b89ea2dc690ea14.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github'
*/
RenderPageController35144e75d0ac58218b89ea2dc690ea14.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController35144e75d0ac58218b89ea2dc690ea14.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github'
*/
RenderPageController35144e75d0ac58218b89ea2dc690ea14.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController35144e75d0ac58218b89ea2dc690ea14.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github'
*/
const RenderPageController35144e75d0ac58218b89ea2dc690ea14Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController35144e75d0ac58218b89ea2dc690ea14.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github'
*/
RenderPageController35144e75d0ac58218b89ea2dc690ea14Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController35144e75d0ac58218b89ea2dc690ea14.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github'
*/
RenderPageController35144e75d0ac58218b89ea2dc690ea14Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController35144e75d0ac58218b89ea2dc690ea14.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController35144e75d0ac58218b89ea2dc690ea14.form = RenderPageController35144e75d0ac58218b89ea2dc690ea14Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/command'
*/
const RenderPageController5edddc7a0bb3dd4415358ccaa59bc5bf = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController5edddc7a0bb3dd4415358ccaa59bc5bf.url(options),
    method: 'get',
})

RenderPageController5edddc7a0bb3dd4415358ccaa59bc5bf.definition = {
    methods: ["get","head"],
    url: '/setup/github/command',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/command'
*/
RenderPageController5edddc7a0bb3dd4415358ccaa59bc5bf.url = (options?: RouteQueryOptions) => {
    return RenderPageController5edddc7a0bb3dd4415358ccaa59bc5bf.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/command'
*/
RenderPageController5edddc7a0bb3dd4415358ccaa59bc5bf.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController5edddc7a0bb3dd4415358ccaa59bc5bf.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/command'
*/
RenderPageController5edddc7a0bb3dd4415358ccaa59bc5bf.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController5edddc7a0bb3dd4415358ccaa59bc5bf.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/command'
*/
const RenderPageController5edddc7a0bb3dd4415358ccaa59bc5bfForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController5edddc7a0bb3dd4415358ccaa59bc5bf.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/command'
*/
RenderPageController5edddc7a0bb3dd4415358ccaa59bc5bfForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController5edddc7a0bb3dd4415358ccaa59bc5bf.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/command'
*/
RenderPageController5edddc7a0bb3dd4415358ccaa59bc5bfForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController5edddc7a0bb3dd4415358ccaa59bc5bf.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController5edddc7a0bb3dd4415358ccaa59bc5bf.form = RenderPageController5edddc7a0bb3dd4415358ccaa59bc5bfForm
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/token'
*/
const RenderPageControllerd31c5ad855ed998d6333b6ff0a6f008a = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerd31c5ad855ed998d6333b6ff0a6f008a.url(options),
    method: 'get',
})

RenderPageControllerd31c5ad855ed998d6333b6ff0a6f008a.definition = {
    methods: ["get","head"],
    url: '/setup/github/token',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/token'
*/
RenderPageControllerd31c5ad855ed998d6333b6ff0a6f008a.url = (options?: RouteQueryOptions) => {
    return RenderPageControllerd31c5ad855ed998d6333b6ff0a6f008a.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/token'
*/
RenderPageControllerd31c5ad855ed998d6333b6ff0a6f008a.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerd31c5ad855ed998d6333b6ff0a6f008a.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/token'
*/
RenderPageControllerd31c5ad855ed998d6333b6ff0a6f008a.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllerd31c5ad855ed998d6333b6ff0a6f008a.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/token'
*/
const RenderPageControllerd31c5ad855ed998d6333b6ff0a6f008aForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerd31c5ad855ed998d6333b6ff0a6f008a.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/token'
*/
RenderPageControllerd31c5ad855ed998d6333b6ff0a6f008aForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerd31c5ad855ed998d6333b6ff0a6f008a.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/token'
*/
RenderPageControllerd31c5ad855ed998d6333b6ff0a6f008aForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerd31c5ad855ed998d6333b6ff0a6f008a.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllerd31c5ad855ed998d6333b6ff0a6f008a.form = RenderPageControllerd31c5ad855ed998d6333b6ff0a6f008aForm
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/repositories'
*/
const RenderPageController8e568b141d263901a9b1d7932b52f179 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController8e568b141d263901a9b1d7932b52f179.url(options),
    method: 'get',
})

RenderPageController8e568b141d263901a9b1d7932b52f179.definition = {
    methods: ["get","head"],
    url: '/setup/github/repositories',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/repositories'
*/
RenderPageController8e568b141d263901a9b1d7932b52f179.url = (options?: RouteQueryOptions) => {
    return RenderPageController8e568b141d263901a9b1d7932b52f179.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/repositories'
*/
RenderPageController8e568b141d263901a9b1d7932b52f179.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController8e568b141d263901a9b1d7932b52f179.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/repositories'
*/
RenderPageController8e568b141d263901a9b1d7932b52f179.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController8e568b141d263901a9b1d7932b52f179.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/repositories'
*/
const RenderPageController8e568b141d263901a9b1d7932b52f179Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8e568b141d263901a9b1d7932b52f179.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/repositories'
*/
RenderPageController8e568b141d263901a9b1d7932b52f179Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8e568b141d263901a9b1d7932b52f179.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/repositories'
*/
RenderPageController8e568b141d263901a9b1d7932b52f179Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8e568b141d263901a9b1d7932b52f179.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController8e568b141d263901a9b1d7932b52f179.form = RenderPageController8e568b141d263901a9b1d7932b52f179Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/connecting'
*/
const RenderPageController31ca468a82d00b004695234756c40489 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController31ca468a82d00b004695234756c40489.url(options),
    method: 'get',
})

RenderPageController31ca468a82d00b004695234756c40489.definition = {
    methods: ["get","head"],
    url: '/setup/github/connecting',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/connecting'
*/
RenderPageController31ca468a82d00b004695234756c40489.url = (options?: RouteQueryOptions) => {
    return RenderPageController31ca468a82d00b004695234756c40489.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/connecting'
*/
RenderPageController31ca468a82d00b004695234756c40489.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController31ca468a82d00b004695234756c40489.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/connecting'
*/
RenderPageController31ca468a82d00b004695234756c40489.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController31ca468a82d00b004695234756c40489.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/connecting'
*/
const RenderPageController31ca468a82d00b004695234756c40489Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController31ca468a82d00b004695234756c40489.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/connecting'
*/
RenderPageController31ca468a82d00b004695234756c40489Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController31ca468a82d00b004695234756c40489.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/github/connecting'
*/
RenderPageController31ca468a82d00b004695234756c40489Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController31ca468a82d00b004695234756c40489.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController31ca468a82d00b004695234756c40489.form = RenderPageController31ca468a82d00b004695234756c40489Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/comments'
*/
const RenderPageController89f03a1c1a5da1963f637bc35077e7a1 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController89f03a1c1a5da1963f637bc35077e7a1.url(options),
    method: 'get',
})

RenderPageController89f03a1c1a5da1963f637bc35077e7a1.definition = {
    methods: ["get","head"],
    url: '/comments',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/comments'
*/
RenderPageController89f03a1c1a5da1963f637bc35077e7a1.url = (options?: RouteQueryOptions) => {
    return RenderPageController89f03a1c1a5da1963f637bc35077e7a1.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/comments'
*/
RenderPageController89f03a1c1a5da1963f637bc35077e7a1.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController89f03a1c1a5da1963f637bc35077e7a1.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/comments'
*/
RenderPageController89f03a1c1a5da1963f637bc35077e7a1.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController89f03a1c1a5da1963f637bc35077e7a1.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/comments'
*/
const RenderPageController89f03a1c1a5da1963f637bc35077e7a1Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController89f03a1c1a5da1963f637bc35077e7a1.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/comments'
*/
RenderPageController89f03a1c1a5da1963f637bc35077e7a1Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController89f03a1c1a5da1963f637bc35077e7a1.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/comments'
*/
RenderPageController89f03a1c1a5da1963f637bc35077e7a1Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController89f03a1c1a5da1963f637bc35077e7a1.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController89f03a1c1a5da1963f637bc35077e7a1.form = RenderPageController89f03a1c1a5da1963f637bc35077e7a1Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/comments/{comment}'
*/
const RenderPageController5d64e47052aad5d85efb249d157cd762 = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController5d64e47052aad5d85efb249d157cd762.url(args, options),
    method: 'get',
})

RenderPageController5d64e47052aad5d85efb249d157cd762.definition = {
    methods: ["get","head"],
    url: '/comments/{comment}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/comments/{comment}'
*/
RenderPageController5d64e47052aad5d85efb249d157cd762.url = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { comment: args }
    }

    if (Array.isArray(args)) {
        args = {
            comment: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        comment: args.comment,
    }

    return RenderPageController5d64e47052aad5d85efb249d157cd762.definition.url
            .replace('{comment}', parsedArgs.comment.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/comments/{comment}'
*/
RenderPageController5d64e47052aad5d85efb249d157cd762.get = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController5d64e47052aad5d85efb249d157cd762.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/comments/{comment}'
*/
RenderPageController5d64e47052aad5d85efb249d157cd762.head = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController5d64e47052aad5d85efb249d157cd762.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/comments/{comment}'
*/
const RenderPageController5d64e47052aad5d85efb249d157cd762Form = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController5d64e47052aad5d85efb249d157cd762.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/comments/{comment}'
*/
RenderPageController5d64e47052aad5d85efb249d157cd762Form.get = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController5d64e47052aad5d85efb249d157cd762.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/comments/{comment}'
*/
RenderPageController5d64e47052aad5d85efb249d157cd762Form.head = (args: { comment: string | number } | [comment: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController5d64e47052aad5d85efb249d157cd762.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController5d64e47052aad5d85efb249d157cd762.form = RenderPageController5d64e47052aad5d85efb249d157cd762Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/reminders'
*/
const RenderPageController527fc7526613b58ab9881c8780e1083c = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController527fc7526613b58ab9881c8780e1083c.url(options),
    method: 'get',
})

RenderPageController527fc7526613b58ab9881c8780e1083c.definition = {
    methods: ["get","head"],
    url: '/reminders',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/reminders'
*/
RenderPageController527fc7526613b58ab9881c8780e1083c.url = (options?: RouteQueryOptions) => {
    return RenderPageController527fc7526613b58ab9881c8780e1083c.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/reminders'
*/
RenderPageController527fc7526613b58ab9881c8780e1083c.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController527fc7526613b58ab9881c8780e1083c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/reminders'
*/
RenderPageController527fc7526613b58ab9881c8780e1083c.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController527fc7526613b58ab9881c8780e1083c.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/reminders'
*/
const RenderPageController527fc7526613b58ab9881c8780e1083cForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController527fc7526613b58ab9881c8780e1083c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/reminders'
*/
RenderPageController527fc7526613b58ab9881c8780e1083cForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController527fc7526613b58ab9881c8780e1083c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/reminders'
*/
RenderPageController527fc7526613b58ab9881c8780e1083cForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController527fc7526613b58ab9881c8780e1083c.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController527fc7526613b58ab9881c8780e1083c.form = RenderPageController527fc7526613b58ab9881c8780e1083cForm
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/reminders/{reminder}'
*/
const RenderPageControllerc6f2f558e4364968ce0b3d041a796a42 = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerc6f2f558e4364968ce0b3d041a796a42.url(args, options),
    method: 'get',
})

RenderPageControllerc6f2f558e4364968ce0b3d041a796a42.definition = {
    methods: ["get","head"],
    url: '/reminders/{reminder}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/reminders/{reminder}'
*/
RenderPageControllerc6f2f558e4364968ce0b3d041a796a42.url = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { reminder: args }
    }

    if (Array.isArray(args)) {
        args = {
            reminder: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        reminder: args.reminder,
    }

    return RenderPageControllerc6f2f558e4364968ce0b3d041a796a42.definition.url
            .replace('{reminder}', parsedArgs.reminder.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/reminders/{reminder}'
*/
RenderPageControllerc6f2f558e4364968ce0b3d041a796a42.get = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerc6f2f558e4364968ce0b3d041a796a42.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/reminders/{reminder}'
*/
RenderPageControllerc6f2f558e4364968ce0b3d041a796a42.head = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllerc6f2f558e4364968ce0b3d041a796a42.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/reminders/{reminder}'
*/
const RenderPageControllerc6f2f558e4364968ce0b3d041a796a42Form = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerc6f2f558e4364968ce0b3d041a796a42.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/reminders/{reminder}'
*/
RenderPageControllerc6f2f558e4364968ce0b3d041a796a42Form.get = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerc6f2f558e4364968ce0b3d041a796a42.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/reminders/{reminder}'
*/
RenderPageControllerc6f2f558e4364968ce0b3d041a796a42Form.head = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerc6f2f558e4364968ce0b3d041a796a42.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllerc6f2f558e4364968ce0b3d041a796a42.form = RenderPageControllerc6f2f558e4364968ce0b3d041a796a42Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/skills'
*/
const RenderPageController959dc9a14e4c2e5eec51ea9e4fbd8146 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController959dc9a14e4c2e5eec51ea9e4fbd8146.url(options),
    method: 'get',
})

RenderPageController959dc9a14e4c2e5eec51ea9e4fbd8146.definition = {
    methods: ["get","head"],
    url: '/skills',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/skills'
*/
RenderPageController959dc9a14e4c2e5eec51ea9e4fbd8146.url = (options?: RouteQueryOptions) => {
    return RenderPageController959dc9a14e4c2e5eec51ea9e4fbd8146.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/skills'
*/
RenderPageController959dc9a14e4c2e5eec51ea9e4fbd8146.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController959dc9a14e4c2e5eec51ea9e4fbd8146.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/skills'
*/
RenderPageController959dc9a14e4c2e5eec51ea9e4fbd8146.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController959dc9a14e4c2e5eec51ea9e4fbd8146.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/skills'
*/
const RenderPageController959dc9a14e4c2e5eec51ea9e4fbd8146Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController959dc9a14e4c2e5eec51ea9e4fbd8146.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/skills'
*/
RenderPageController959dc9a14e4c2e5eec51ea9e4fbd8146Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController959dc9a14e4c2e5eec51ea9e4fbd8146.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/skills'
*/
RenderPageController959dc9a14e4c2e5eec51ea9e4fbd8146Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController959dc9a14e4c2e5eec51ea9e4fbd8146.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController959dc9a14e4c2e5eec51ea9e4fbd8146.form = RenderPageController959dc9a14e4c2e5eec51ea9e4fbd8146Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/skills/{skill}'
*/
const RenderPageControllerbc852ec7cdfd511d7803b46eb2795db1 = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerbc852ec7cdfd511d7803b46eb2795db1.url(args, options),
    method: 'get',
})

RenderPageControllerbc852ec7cdfd511d7803b46eb2795db1.definition = {
    methods: ["get","head"],
    url: '/skills/{skill}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/skills/{skill}'
*/
RenderPageControllerbc852ec7cdfd511d7803b46eb2795db1.url = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { skill: args }
    }

    if (Array.isArray(args)) {
        args = {
            skill: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        skill: args.skill,
    }

    return RenderPageControllerbc852ec7cdfd511d7803b46eb2795db1.definition.url
            .replace('{skill}', parsedArgs.skill.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/skills/{skill}'
*/
RenderPageControllerbc852ec7cdfd511d7803b46eb2795db1.get = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerbc852ec7cdfd511d7803b46eb2795db1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/skills/{skill}'
*/
RenderPageControllerbc852ec7cdfd511d7803b46eb2795db1.head = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllerbc852ec7cdfd511d7803b46eb2795db1.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/skills/{skill}'
*/
const RenderPageControllerbc852ec7cdfd511d7803b46eb2795db1Form = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerbc852ec7cdfd511d7803b46eb2795db1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/skills/{skill}'
*/
RenderPageControllerbc852ec7cdfd511d7803b46eb2795db1Form.get = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerbc852ec7cdfd511d7803b46eb2795db1.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/skills/{skill}'
*/
RenderPageControllerbc852ec7cdfd511d7803b46eb2795db1Form.head = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerbc852ec7cdfd511d7803b46eb2795db1.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllerbc852ec7cdfd511d7803b46eb2795db1.form = RenderPageControllerbc852ec7cdfd511d7803b46eb2795db1Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/profiles'
*/
const RenderPageControllerd65df2d1a7654f6080c3201dacd92be8 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerd65df2d1a7654f6080c3201dacd92be8.url(options),
    method: 'get',
})

RenderPageControllerd65df2d1a7654f6080c3201dacd92be8.definition = {
    methods: ["get","head"],
    url: '/profiles',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/profiles'
*/
RenderPageControllerd65df2d1a7654f6080c3201dacd92be8.url = (options?: RouteQueryOptions) => {
    return RenderPageControllerd65df2d1a7654f6080c3201dacd92be8.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/profiles'
*/
RenderPageControllerd65df2d1a7654f6080c3201dacd92be8.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerd65df2d1a7654f6080c3201dacd92be8.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/profiles'
*/
RenderPageControllerd65df2d1a7654f6080c3201dacd92be8.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllerd65df2d1a7654f6080c3201dacd92be8.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/profiles'
*/
const RenderPageControllerd65df2d1a7654f6080c3201dacd92be8Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerd65df2d1a7654f6080c3201dacd92be8.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/profiles'
*/
RenderPageControllerd65df2d1a7654f6080c3201dacd92be8Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerd65df2d1a7654f6080c3201dacd92be8.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/profiles'
*/
RenderPageControllerd65df2d1a7654f6080c3201dacd92be8Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerd65df2d1a7654f6080c3201dacd92be8.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllerd65df2d1a7654f6080c3201dacd92be8.form = RenderPageControllerd65df2d1a7654f6080c3201dacd92be8Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/profiles/{profile}'
*/
const RenderPageController8b6e1f81889ab3c2709abf8f1ec457dc = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController8b6e1f81889ab3c2709abf8f1ec457dc.url(args, options),
    method: 'get',
})

RenderPageController8b6e1f81889ab3c2709abf8f1ec457dc.definition = {
    methods: ["get","head"],
    url: '/profiles/{profile}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/profiles/{profile}'
*/
RenderPageController8b6e1f81889ab3c2709abf8f1ec457dc.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { profile: args }
    }

    if (Array.isArray(args)) {
        args = {
            profile: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
    }

    return RenderPageController8b6e1f81889ab3c2709abf8f1ec457dc.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/profiles/{profile}'
*/
RenderPageController8b6e1f81889ab3c2709abf8f1ec457dc.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController8b6e1f81889ab3c2709abf8f1ec457dc.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/profiles/{profile}'
*/
RenderPageController8b6e1f81889ab3c2709abf8f1ec457dc.head = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController8b6e1f81889ab3c2709abf8f1ec457dc.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/profiles/{profile}'
*/
const RenderPageController8b6e1f81889ab3c2709abf8f1ec457dcForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8b6e1f81889ab3c2709abf8f1ec457dc.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/profiles/{profile}'
*/
RenderPageController8b6e1f81889ab3c2709abf8f1ec457dcForm.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8b6e1f81889ab3c2709abf8f1ec457dc.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/profiles/{profile}'
*/
RenderPageController8b6e1f81889ab3c2709abf8f1ec457dcForm.head = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController8b6e1f81889ab3c2709abf8f1ec457dc.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController8b6e1f81889ab3c2709abf8f1ec457dc.form = RenderPageController8b6e1f81889ab3c2709abf8f1ec457dcForm
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/documents'
*/
const RenderPageControllerbd5e5e4a143392a0ec6ea16d35860190 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerbd5e5e4a143392a0ec6ea16d35860190.url(options),
    method: 'get',
})

RenderPageControllerbd5e5e4a143392a0ec6ea16d35860190.definition = {
    methods: ["get","head"],
    url: '/documents',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/documents'
*/
RenderPageControllerbd5e5e4a143392a0ec6ea16d35860190.url = (options?: RouteQueryOptions) => {
    return RenderPageControllerbd5e5e4a143392a0ec6ea16d35860190.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/documents'
*/
RenderPageControllerbd5e5e4a143392a0ec6ea16d35860190.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerbd5e5e4a143392a0ec6ea16d35860190.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/documents'
*/
RenderPageControllerbd5e5e4a143392a0ec6ea16d35860190.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllerbd5e5e4a143392a0ec6ea16d35860190.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/documents'
*/
const RenderPageControllerbd5e5e4a143392a0ec6ea16d35860190Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerbd5e5e4a143392a0ec6ea16d35860190.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/documents'
*/
RenderPageControllerbd5e5e4a143392a0ec6ea16d35860190Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerbd5e5e4a143392a0ec6ea16d35860190.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/documents'
*/
RenderPageControllerbd5e5e4a143392a0ec6ea16d35860190Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerbd5e5e4a143392a0ec6ea16d35860190.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllerbd5e5e4a143392a0ec6ea16d35860190.form = RenderPageControllerbd5e5e4a143392a0ec6ea16d35860190Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/documents/{document}'
*/
const RenderPageController31fcaabd29cb1f797972cec330c8fe14 = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController31fcaabd29cb1f797972cec330c8fe14.url(args, options),
    method: 'get',
})

RenderPageController31fcaabd29cb1f797972cec330c8fe14.definition = {
    methods: ["get","head"],
    url: '/documents/{document}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/documents/{document}'
*/
RenderPageController31fcaabd29cb1f797972cec330c8fe14.url = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { document: args }
    }

    if (Array.isArray(args)) {
        args = {
            document: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        document: args.document,
    }

    return RenderPageController31fcaabd29cb1f797972cec330c8fe14.definition.url
            .replace('{document}', parsedArgs.document.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/documents/{document}'
*/
RenderPageController31fcaabd29cb1f797972cec330c8fe14.get = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController31fcaabd29cb1f797972cec330c8fe14.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/documents/{document}'
*/
RenderPageController31fcaabd29cb1f797972cec330c8fe14.head = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController31fcaabd29cb1f797972cec330c8fe14.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/documents/{document}'
*/
const RenderPageController31fcaabd29cb1f797972cec330c8fe14Form = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController31fcaabd29cb1f797972cec330c8fe14.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/documents/{document}'
*/
RenderPageController31fcaabd29cb1f797972cec330c8fe14Form.get = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController31fcaabd29cb1f797972cec330c8fe14.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/documents/{document}'
*/
RenderPageController31fcaabd29cb1f797972cec330c8fe14Form.head = (args: { document: string | number } | [document: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController31fcaabd29cb1f797972cec330c8fe14.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController31fcaabd29cb1f797972cec330c8fe14.form = RenderPageController31fcaabd29cb1f797972cec330c8fe14Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/questions'
*/
const RenderPageControllerbf02e0a3991e89fe8e293a0a7686829b = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerbf02e0a3991e89fe8e293a0a7686829b.url(options),
    method: 'get',
})

RenderPageControllerbf02e0a3991e89fe8e293a0a7686829b.definition = {
    methods: ["get","head"],
    url: '/questions',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/questions'
*/
RenderPageControllerbf02e0a3991e89fe8e293a0a7686829b.url = (options?: RouteQueryOptions) => {
    return RenderPageControllerbf02e0a3991e89fe8e293a0a7686829b.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/questions'
*/
RenderPageControllerbf02e0a3991e89fe8e293a0a7686829b.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerbf02e0a3991e89fe8e293a0a7686829b.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/questions'
*/
RenderPageControllerbf02e0a3991e89fe8e293a0a7686829b.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllerbf02e0a3991e89fe8e293a0a7686829b.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/questions'
*/
const RenderPageControllerbf02e0a3991e89fe8e293a0a7686829bForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerbf02e0a3991e89fe8e293a0a7686829b.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/questions'
*/
RenderPageControllerbf02e0a3991e89fe8e293a0a7686829bForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerbf02e0a3991e89fe8e293a0a7686829b.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/questions'
*/
RenderPageControllerbf02e0a3991e89fe8e293a0a7686829bForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerbf02e0a3991e89fe8e293a0a7686829b.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllerbf02e0a3991e89fe8e293a0a7686829b.form = RenderPageControllerbf02e0a3991e89fe8e293a0a7686829bForm
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/questions/{question}'
*/
const RenderPageControllerea9aafeb8362f904298325d8f23301db = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerea9aafeb8362f904298325d8f23301db.url(args, options),
    method: 'get',
})

RenderPageControllerea9aafeb8362f904298325d8f23301db.definition = {
    methods: ["get","head"],
    url: '/questions/{question}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/questions/{question}'
*/
RenderPageControllerea9aafeb8362f904298325d8f23301db.url = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { question: args }
    }

    if (Array.isArray(args)) {
        args = {
            question: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        question: args.question,
    }

    return RenderPageControllerea9aafeb8362f904298325d8f23301db.definition.url
            .replace('{question}', parsedArgs.question.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/questions/{question}'
*/
RenderPageControllerea9aafeb8362f904298325d8f23301db.get = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerea9aafeb8362f904298325d8f23301db.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/questions/{question}'
*/
RenderPageControllerea9aafeb8362f904298325d8f23301db.head = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllerea9aafeb8362f904298325d8f23301db.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/questions/{question}'
*/
const RenderPageControllerea9aafeb8362f904298325d8f23301dbForm = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerea9aafeb8362f904298325d8f23301db.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/questions/{question}'
*/
RenderPageControllerea9aafeb8362f904298325d8f23301dbForm.get = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerea9aafeb8362f904298325d8f23301db.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/questions/{question}'
*/
RenderPageControllerea9aafeb8362f904298325d8f23301dbForm.head = (args: { question: string | number } | [question: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerea9aafeb8362f904298325d8f23301db.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllerea9aafeb8362f904298325d8f23301db.form = RenderPageControllerea9aafeb8362f904298325d8f23301dbForm
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/memories'
*/
const RenderPageController9209cc78390ad987cdf09ddefca567f3 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController9209cc78390ad987cdf09ddefca567f3.url(options),
    method: 'get',
})

RenderPageController9209cc78390ad987cdf09ddefca567f3.definition = {
    methods: ["get","head"],
    url: '/memories',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/memories'
*/
RenderPageController9209cc78390ad987cdf09ddefca567f3.url = (options?: RouteQueryOptions) => {
    return RenderPageController9209cc78390ad987cdf09ddefca567f3.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/memories'
*/
RenderPageController9209cc78390ad987cdf09ddefca567f3.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController9209cc78390ad987cdf09ddefca567f3.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/memories'
*/
RenderPageController9209cc78390ad987cdf09ddefca567f3.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController9209cc78390ad987cdf09ddefca567f3.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/memories'
*/
const RenderPageController9209cc78390ad987cdf09ddefca567f3Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController9209cc78390ad987cdf09ddefca567f3.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/memories'
*/
RenderPageController9209cc78390ad987cdf09ddefca567f3Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController9209cc78390ad987cdf09ddefca567f3.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/memories'
*/
RenderPageController9209cc78390ad987cdf09ddefca567f3Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController9209cc78390ad987cdf09ddefca567f3.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController9209cc78390ad987cdf09ddefca567f3.form = RenderPageController9209cc78390ad987cdf09ddefca567f3Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/memories/{memory}'
*/
const RenderPageControllerad0526064a106252f744c24040219d8b = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerad0526064a106252f744c24040219d8b.url(args, options),
    method: 'get',
})

RenderPageControllerad0526064a106252f744c24040219d8b.definition = {
    methods: ["get","head"],
    url: '/memories/{memory}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/memories/{memory}'
*/
RenderPageControllerad0526064a106252f744c24040219d8b.url = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { memory: args }
    }

    if (Array.isArray(args)) {
        args = {
            memory: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        memory: args.memory,
    }

    return RenderPageControllerad0526064a106252f744c24040219d8b.definition.url
            .replace('{memory}', parsedArgs.memory.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/memories/{memory}'
*/
RenderPageControllerad0526064a106252f744c24040219d8b.get = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerad0526064a106252f744c24040219d8b.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/memories/{memory}'
*/
RenderPageControllerad0526064a106252f744c24040219d8b.head = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllerad0526064a106252f744c24040219d8b.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/memories/{memory}'
*/
const RenderPageControllerad0526064a106252f744c24040219d8bForm = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerad0526064a106252f744c24040219d8b.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/memories/{memory}'
*/
RenderPageControllerad0526064a106252f744c24040219d8bForm.get = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerad0526064a106252f744c24040219d8b.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/memories/{memory}'
*/
RenderPageControllerad0526064a106252f744c24040219d8bForm.head = (args: { memory: string | number } | [memory: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerad0526064a106252f744c24040219d8b.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllerad0526064a106252f744c24040219d8b.form = RenderPageControllerad0526064a106252f744c24040219d8bForm
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/scripts'
*/
const RenderPageControllere01f7fa0166704d728762cc90ac64200 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllere01f7fa0166704d728762cc90ac64200.url(options),
    method: 'get',
})

RenderPageControllere01f7fa0166704d728762cc90ac64200.definition = {
    methods: ["get","head"],
    url: '/scripts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/scripts'
*/
RenderPageControllere01f7fa0166704d728762cc90ac64200.url = (options?: RouteQueryOptions) => {
    return RenderPageControllere01f7fa0166704d728762cc90ac64200.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/scripts'
*/
RenderPageControllere01f7fa0166704d728762cc90ac64200.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllere01f7fa0166704d728762cc90ac64200.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/scripts'
*/
RenderPageControllere01f7fa0166704d728762cc90ac64200.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllere01f7fa0166704d728762cc90ac64200.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/scripts'
*/
const RenderPageControllere01f7fa0166704d728762cc90ac64200Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllere01f7fa0166704d728762cc90ac64200.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/scripts'
*/
RenderPageControllere01f7fa0166704d728762cc90ac64200Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllere01f7fa0166704d728762cc90ac64200.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/scripts'
*/
RenderPageControllere01f7fa0166704d728762cc90ac64200Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllere01f7fa0166704d728762cc90ac64200.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllere01f7fa0166704d728762cc90ac64200.form = RenderPageControllere01f7fa0166704d728762cc90ac64200Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/scripts/{script}'
*/
const RenderPageController0ad67968511ca3af21ee49a65d71d031 = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController0ad67968511ca3af21ee49a65d71d031.url(args, options),
    method: 'get',
})

RenderPageController0ad67968511ca3af21ee49a65d71d031.definition = {
    methods: ["get","head"],
    url: '/scripts/{script}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/scripts/{script}'
*/
RenderPageController0ad67968511ca3af21ee49a65d71d031.url = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { script: args }
    }

    if (Array.isArray(args)) {
        args = {
            script: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        script: args.script,
    }

    return RenderPageController0ad67968511ca3af21ee49a65d71d031.definition.url
            .replace('{script}', parsedArgs.script.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/scripts/{script}'
*/
RenderPageController0ad67968511ca3af21ee49a65d71d031.get = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController0ad67968511ca3af21ee49a65d71d031.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/scripts/{script}'
*/
RenderPageController0ad67968511ca3af21ee49a65d71d031.head = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController0ad67968511ca3af21ee49a65d71d031.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/scripts/{script}'
*/
const RenderPageController0ad67968511ca3af21ee49a65d71d031Form = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController0ad67968511ca3af21ee49a65d71d031.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/scripts/{script}'
*/
RenderPageController0ad67968511ca3af21ee49a65d71d031Form.get = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController0ad67968511ca3af21ee49a65d71d031.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/scripts/{script}'
*/
RenderPageController0ad67968511ca3af21ee49a65d71d031Form.head = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController0ad67968511ca3af21ee49a65d71d031.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController0ad67968511ca3af21ee49a65d71d031.form = RenderPageController0ad67968511ca3af21ee49a65d71d031Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login'
*/
const RenderPageControllerb6041c76e8e1cd791f8f89d035d48611 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerb6041c76e8e1cd791f8f89d035d48611.url(options),
    method: 'get',
})

RenderPageControllerb6041c76e8e1cd791f8f89d035d48611.definition = {
    methods: ["get","head"],
    url: '/login',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login'
*/
RenderPageControllerb6041c76e8e1cd791f8f89d035d48611.url = (options?: RouteQueryOptions) => {
    return RenderPageControllerb6041c76e8e1cd791f8f89d035d48611.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login'
*/
RenderPageControllerb6041c76e8e1cd791f8f89d035d48611.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerb6041c76e8e1cd791f8f89d035d48611.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login'
*/
RenderPageControllerb6041c76e8e1cd791f8f89d035d48611.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllerb6041c76e8e1cd791f8f89d035d48611.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login'
*/
const RenderPageControllerb6041c76e8e1cd791f8f89d035d48611Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerb6041c76e8e1cd791f8f89d035d48611.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login'
*/
RenderPageControllerb6041c76e8e1cd791f8f89d035d48611Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerb6041c76e8e1cd791f8f89d035d48611.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login'
*/
RenderPageControllerb6041c76e8e1cd791f8f89d035d48611Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerb6041c76e8e1cd791f8f89d035d48611.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllerb6041c76e8e1cd791f8f89d035d48611.form = RenderPageControllerb6041c76e8e1cd791f8f89d035d48611Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/code'
*/
const RenderPageController9e779959ab583f8eda7eff35e243b367 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController9e779959ab583f8eda7eff35e243b367.url(options),
    method: 'get',
})

RenderPageController9e779959ab583f8eda7eff35e243b367.definition = {
    methods: ["get","head"],
    url: '/login/code',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/code'
*/
RenderPageController9e779959ab583f8eda7eff35e243b367.url = (options?: RouteQueryOptions) => {
    return RenderPageController9e779959ab583f8eda7eff35e243b367.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/code'
*/
RenderPageController9e779959ab583f8eda7eff35e243b367.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController9e779959ab583f8eda7eff35e243b367.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/code'
*/
RenderPageController9e779959ab583f8eda7eff35e243b367.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController9e779959ab583f8eda7eff35e243b367.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/code'
*/
const RenderPageController9e779959ab583f8eda7eff35e243b367Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController9e779959ab583f8eda7eff35e243b367.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/code'
*/
RenderPageController9e779959ab583f8eda7eff35e243b367Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController9e779959ab583f8eda7eff35e243b367.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/code'
*/
RenderPageController9e779959ab583f8eda7eff35e243b367Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController9e779959ab583f8eda7eff35e243b367.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController9e779959ab583f8eda7eff35e243b367.form = RenderPageController9e779959ab583f8eda7eff35e243b367Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/backup-code'
*/
const RenderPageController4793e5c19dcb25941f3eaebdd0a9b6ff = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController4793e5c19dcb25941f3eaebdd0a9b6ff.url(options),
    method: 'get',
})

RenderPageController4793e5c19dcb25941f3eaebdd0a9b6ff.definition = {
    methods: ["get","head"],
    url: '/login/backup-code',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/backup-code'
*/
RenderPageController4793e5c19dcb25941f3eaebdd0a9b6ff.url = (options?: RouteQueryOptions) => {
    return RenderPageController4793e5c19dcb25941f3eaebdd0a9b6ff.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/backup-code'
*/
RenderPageController4793e5c19dcb25941f3eaebdd0a9b6ff.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController4793e5c19dcb25941f3eaebdd0a9b6ff.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/backup-code'
*/
RenderPageController4793e5c19dcb25941f3eaebdd0a9b6ff.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController4793e5c19dcb25941f3eaebdd0a9b6ff.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/backup-code'
*/
const RenderPageController4793e5c19dcb25941f3eaebdd0a9b6ffForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController4793e5c19dcb25941f3eaebdd0a9b6ff.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/backup-code'
*/
RenderPageController4793e5c19dcb25941f3eaebdd0a9b6ffForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController4793e5c19dcb25941f3eaebdd0a9b6ff.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/login/backup-code'
*/
RenderPageController4793e5c19dcb25941f3eaebdd0a9b6ffForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController4793e5c19dcb25941f3eaebdd0a9b6ff.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController4793e5c19dcb25941f3eaebdd0a9b6ff.form = RenderPageController4793e5c19dcb25941f3eaebdd0a9b6ffForm
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings'
*/
const RenderPageController4b87d2df7e3aa853f6720faea796e36c = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'get',
})

RenderPageController4b87d2df7e3aa853f6720faea796e36c.definition = {
    methods: ["get","head"],
    url: '/settings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings'
*/
RenderPageController4b87d2df7e3aa853f6720faea796e36c.url = (options?: RouteQueryOptions) => {
    return RenderPageController4b87d2df7e3aa853f6720faea796e36c.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings'
*/
RenderPageController4b87d2df7e3aa853f6720faea796e36c.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings'
*/
RenderPageController4b87d2df7e3aa853f6720faea796e36c.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings'
*/
const RenderPageController4b87d2df7e3aa853f6720faea796e36cForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings'
*/
RenderPageController4b87d2df7e3aa853f6720faea796e36cForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController4b87d2df7e3aa853f6720faea796e36c.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings'
*/
RenderPageController4b87d2df7e3aa853f6720faea796e36cForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController4b87d2df7e3aa853f6720faea796e36c.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController4b87d2df7e3aa853f6720faea796e36c.form = RenderPageController4b87d2df7e3aa853f6720faea796e36cForm
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings/setups'
*/
const RenderPageController100be6cc1b726aab22a24f2b4aba2d27 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController100be6cc1b726aab22a24f2b4aba2d27.url(options),
    method: 'get',
})

RenderPageController100be6cc1b726aab22a24f2b4aba2d27.definition = {
    methods: ["get","head"],
    url: '/settings/setups',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings/setups'
*/
RenderPageController100be6cc1b726aab22a24f2b4aba2d27.url = (options?: RouteQueryOptions) => {
    return RenderPageController100be6cc1b726aab22a24f2b4aba2d27.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings/setups'
*/
RenderPageController100be6cc1b726aab22a24f2b4aba2d27.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController100be6cc1b726aab22a24f2b4aba2d27.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings/setups'
*/
RenderPageController100be6cc1b726aab22a24f2b4aba2d27.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController100be6cc1b726aab22a24f2b4aba2d27.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings/setups'
*/
const RenderPageController100be6cc1b726aab22a24f2b4aba2d27Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController100be6cc1b726aab22a24f2b4aba2d27.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings/setups'
*/
RenderPageController100be6cc1b726aab22a24f2b4aba2d27Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController100be6cc1b726aab22a24f2b4aba2d27.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/settings/setups'
*/
RenderPageController100be6cc1b726aab22a24f2b4aba2d27Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController100be6cc1b726aab22a24f2b4aba2d27.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController100be6cc1b726aab22a24f2b4aba2d27.form = RenderPageController100be6cc1b726aab22a24f2b4aba2d27Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup'
*/
const RenderPageController2d4ca18360b2bcf78eaf4815fa03bc90 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController2d4ca18360b2bcf78eaf4815fa03bc90.url(options),
    method: 'get',
})

RenderPageController2d4ca18360b2bcf78eaf4815fa03bc90.definition = {
    methods: ["get","head"],
    url: '/setup',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup'
*/
RenderPageController2d4ca18360b2bcf78eaf4815fa03bc90.url = (options?: RouteQueryOptions) => {
    return RenderPageController2d4ca18360b2bcf78eaf4815fa03bc90.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup'
*/
RenderPageController2d4ca18360b2bcf78eaf4815fa03bc90.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController2d4ca18360b2bcf78eaf4815fa03bc90.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup'
*/
RenderPageController2d4ca18360b2bcf78eaf4815fa03bc90.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController2d4ca18360b2bcf78eaf4815fa03bc90.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup'
*/
const RenderPageController2d4ca18360b2bcf78eaf4815fa03bc90Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController2d4ca18360b2bcf78eaf4815fa03bc90.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup'
*/
RenderPageController2d4ca18360b2bcf78eaf4815fa03bc90Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController2d4ca18360b2bcf78eaf4815fa03bc90.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup'
*/
RenderPageController2d4ca18360b2bcf78eaf4815fa03bc90Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController2d4ca18360b2bcf78eaf4815fa03bc90.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController2d4ca18360b2bcf78eaf4815fa03bc90.form = RenderPageController2d4ca18360b2bcf78eaf4815fa03bc90Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/name'
*/
const RenderPageController2576cce028f9dcd8dc8bb74762cb8ed6 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController2576cce028f9dcd8dc8bb74762cb8ed6.url(options),
    method: 'get',
})

RenderPageController2576cce028f9dcd8dc8bb74762cb8ed6.definition = {
    methods: ["get","head"],
    url: '/setup/name',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/name'
*/
RenderPageController2576cce028f9dcd8dc8bb74762cb8ed6.url = (options?: RouteQueryOptions) => {
    return RenderPageController2576cce028f9dcd8dc8bb74762cb8ed6.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/name'
*/
RenderPageController2576cce028f9dcd8dc8bb74762cb8ed6.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController2576cce028f9dcd8dc8bb74762cb8ed6.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/name'
*/
RenderPageController2576cce028f9dcd8dc8bb74762cb8ed6.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController2576cce028f9dcd8dc8bb74762cb8ed6.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/name'
*/
const RenderPageController2576cce028f9dcd8dc8bb74762cb8ed6Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController2576cce028f9dcd8dc8bb74762cb8ed6.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/name'
*/
RenderPageController2576cce028f9dcd8dc8bb74762cb8ed6Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController2576cce028f9dcd8dc8bb74762cb8ed6.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/name'
*/
RenderPageController2576cce028f9dcd8dc8bb74762cb8ed6Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController2576cce028f9dcd8dc8bb74762cb8ed6.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController2576cce028f9dcd8dc8bb74762cb8ed6.form = RenderPageController2576cce028f9dcd8dc8bb74762cb8ed6Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/email'
*/
const RenderPageControllera55846d5f1003aa669ae414d7c4b0097 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllera55846d5f1003aa669ae414d7c4b0097.url(options),
    method: 'get',
})

RenderPageControllera55846d5f1003aa669ae414d7c4b0097.definition = {
    methods: ["get","head"],
    url: '/setup/email',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/email'
*/
RenderPageControllera55846d5f1003aa669ae414d7c4b0097.url = (options?: RouteQueryOptions) => {
    return RenderPageControllera55846d5f1003aa669ae414d7c4b0097.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/email'
*/
RenderPageControllera55846d5f1003aa669ae414d7c4b0097.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllera55846d5f1003aa669ae414d7c4b0097.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/email'
*/
RenderPageControllera55846d5f1003aa669ae414d7c4b0097.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllera55846d5f1003aa669ae414d7c4b0097.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/email'
*/
const RenderPageControllera55846d5f1003aa669ae414d7c4b0097Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllera55846d5f1003aa669ae414d7c4b0097.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/email'
*/
RenderPageControllera55846d5f1003aa669ae414d7c4b0097Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllera55846d5f1003aa669ae414d7c4b0097.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/email'
*/
RenderPageControllera55846d5f1003aa669ae414d7c4b0097Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllera55846d5f1003aa669ae414d7c4b0097.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllera55846d5f1003aa669ae414d7c4b0097.form = RenderPageControllera55846d5f1003aa669ae414d7c4b0097Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/password'
*/
const RenderPageControllerf5df850eb43cc00fb8411aaef04f16b0 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerf5df850eb43cc00fb8411aaef04f16b0.url(options),
    method: 'get',
})

RenderPageControllerf5df850eb43cc00fb8411aaef04f16b0.definition = {
    methods: ["get","head"],
    url: '/setup/password',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/password'
*/
RenderPageControllerf5df850eb43cc00fb8411aaef04f16b0.url = (options?: RouteQueryOptions) => {
    return RenderPageControllerf5df850eb43cc00fb8411aaef04f16b0.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/password'
*/
RenderPageControllerf5df850eb43cc00fb8411aaef04f16b0.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllerf5df850eb43cc00fb8411aaef04f16b0.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/password'
*/
RenderPageControllerf5df850eb43cc00fb8411aaef04f16b0.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllerf5df850eb43cc00fb8411aaef04f16b0.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/password'
*/
const RenderPageControllerf5df850eb43cc00fb8411aaef04f16b0Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerf5df850eb43cc00fb8411aaef04f16b0.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/password'
*/
RenderPageControllerf5df850eb43cc00fb8411aaef04f16b0Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerf5df850eb43cc00fb8411aaef04f16b0.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/password'
*/
RenderPageControllerf5df850eb43cc00fb8411aaef04f16b0Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllerf5df850eb43cc00fb8411aaef04f16b0.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllerf5df850eb43cc00fb8411aaef04f16b0.form = RenderPageControllerf5df850eb43cc00fb8411aaef04f16b0Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/security'
*/
const RenderPageControllered8fc49a58c87f44d3594dd3483494fb = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllered8fc49a58c87f44d3594dd3483494fb.url(options),
    method: 'get',
})

RenderPageControllered8fc49a58c87f44d3594dd3483494fb.definition = {
    methods: ["get","head"],
    url: '/setup/security',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/security'
*/
RenderPageControllered8fc49a58c87f44d3594dd3483494fb.url = (options?: RouteQueryOptions) => {
    return RenderPageControllered8fc49a58c87f44d3594dd3483494fb.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/security'
*/
RenderPageControllered8fc49a58c87f44d3594dd3483494fb.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllered8fc49a58c87f44d3594dd3483494fb.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/security'
*/
RenderPageControllered8fc49a58c87f44d3594dd3483494fb.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllered8fc49a58c87f44d3594dd3483494fb.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/security'
*/
const RenderPageControllered8fc49a58c87f44d3594dd3483494fbForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllered8fc49a58c87f44d3594dd3483494fb.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/security'
*/
RenderPageControllered8fc49a58c87f44d3594dd3483494fbForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllered8fc49a58c87f44d3594dd3483494fb.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/security'
*/
RenderPageControllered8fc49a58c87f44d3594dd3483494fbForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllered8fc49a58c87f44d3594dd3483494fb.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllered8fc49a58c87f44d3594dd3483494fb.form = RenderPageControllered8fc49a58c87f44d3594dd3483494fbForm
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/scan'
*/
const RenderPageController112a59f1fd9cb8e8608a2d9e8a43d3b8 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController112a59f1fd9cb8e8608a2d9e8a43d3b8.url(options),
    method: 'get',
})

RenderPageController112a59f1fd9cb8e8608a2d9e8a43d3b8.definition = {
    methods: ["get","head"],
    url: '/setup/scan',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/scan'
*/
RenderPageController112a59f1fd9cb8e8608a2d9e8a43d3b8.url = (options?: RouteQueryOptions) => {
    return RenderPageController112a59f1fd9cb8e8608a2d9e8a43d3b8.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/scan'
*/
RenderPageController112a59f1fd9cb8e8608a2d9e8a43d3b8.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageController112a59f1fd9cb8e8608a2d9e8a43d3b8.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/scan'
*/
RenderPageController112a59f1fd9cb8e8608a2d9e8a43d3b8.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageController112a59f1fd9cb8e8608a2d9e8a43d3b8.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/scan'
*/
const RenderPageController112a59f1fd9cb8e8608a2d9e8a43d3b8Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController112a59f1fd9cb8e8608a2d9e8a43d3b8.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/scan'
*/
RenderPageController112a59f1fd9cb8e8608a2d9e8a43d3b8Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController112a59f1fd9cb8e8608a2d9e8a43d3b8.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/scan'
*/
RenderPageController112a59f1fd9cb8e8608a2d9e8a43d3b8Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageController112a59f1fd9cb8e8608a2d9e8a43d3b8.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageController112a59f1fd9cb8e8608a2d9e8a43d3b8.form = RenderPageController112a59f1fd9cb8e8608a2d9e8a43d3b8Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/codes'
*/
const RenderPageControllercfca07b5735baa0fc71e9ce24e74b463 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllercfca07b5735baa0fc71e9ce24e74b463.url(options),
    method: 'get',
})

RenderPageControllercfca07b5735baa0fc71e9ce24e74b463.definition = {
    methods: ["get","head"],
    url: '/setup/codes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/codes'
*/
RenderPageControllercfca07b5735baa0fc71e9ce24e74b463.url = (options?: RouteQueryOptions) => {
    return RenderPageControllercfca07b5735baa0fc71e9ce24e74b463.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/codes'
*/
RenderPageControllercfca07b5735baa0fc71e9ce24e74b463.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllercfca07b5735baa0fc71e9ce24e74b463.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/codes'
*/
RenderPageControllercfca07b5735baa0fc71e9ce24e74b463.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllercfca07b5735baa0fc71e9ce24e74b463.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/codes'
*/
const RenderPageControllercfca07b5735baa0fc71e9ce24e74b463Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllercfca07b5735baa0fc71e9ce24e74b463.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/codes'
*/
RenderPageControllercfca07b5735baa0fc71e9ce24e74b463Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllercfca07b5735baa0fc71e9ce24e74b463.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/codes'
*/
RenderPageControllercfca07b5735baa0fc71e9ce24e74b463Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllercfca07b5735baa0fc71e9ce24e74b463.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllercfca07b5735baa0fc71e9ce24e74b463.form = RenderPageControllercfca07b5735baa0fc71e9ce24e74b463Form
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/done'
*/
const RenderPageControllere135de2945b3498e14b26cfa54e64adf = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllere135de2945b3498e14b26cfa54e64adf.url(options),
    method: 'get',
})

RenderPageControllere135de2945b3498e14b26cfa54e64adf.definition = {
    methods: ["get","head"],
    url: '/setup/done',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/done'
*/
RenderPageControllere135de2945b3498e14b26cfa54e64adf.url = (options?: RouteQueryOptions) => {
    return RenderPageControllere135de2945b3498e14b26cfa54e64adf.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/done'
*/
RenderPageControllere135de2945b3498e14b26cfa54e64adf.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllere135de2945b3498e14b26cfa54e64adf.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/done'
*/
RenderPageControllere135de2945b3498e14b26cfa54e64adf.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllere135de2945b3498e14b26cfa54e64adf.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/done'
*/
const RenderPageControllere135de2945b3498e14b26cfa54e64adfForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllere135de2945b3498e14b26cfa54e64adf.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/done'
*/
RenderPageControllere135de2945b3498e14b26cfa54e64adfForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllere135de2945b3498e14b26cfa54e64adf.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/done'
*/
RenderPageControllere135de2945b3498e14b26cfa54e64adfForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllere135de2945b3498e14b26cfa54e64adf.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllere135de2945b3498e14b26cfa54e64adf.form = RenderPageControllere135de2945b3498e14b26cfa54e64adfForm
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/accounts'
*/
const RenderPageControllercac0c90e1cc3104a927ba448b49c6e16 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllercac0c90e1cc3104a927ba448b49c6e16.url(options),
    method: 'get',
})

RenderPageControllercac0c90e1cc3104a927ba448b49c6e16.definition = {
    methods: ["get","head"],
    url: '/setup/accounts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/accounts'
*/
RenderPageControllercac0c90e1cc3104a927ba448b49c6e16.url = (options?: RouteQueryOptions) => {
    return RenderPageControllercac0c90e1cc3104a927ba448b49c6e16.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/accounts'
*/
RenderPageControllercac0c90e1cc3104a927ba448b49c6e16.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RenderPageControllercac0c90e1cc3104a927ba448b49c6e16.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/accounts'
*/
RenderPageControllercac0c90e1cc3104a927ba448b49c6e16.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RenderPageControllercac0c90e1cc3104a927ba448b49c6e16.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/accounts'
*/
const RenderPageControllercac0c90e1cc3104a927ba448b49c6e16Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllercac0c90e1cc3104a927ba448b49c6e16.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/accounts'
*/
RenderPageControllercac0c90e1cc3104a927ba448b49c6e16Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllercac0c90e1cc3104a927ba448b49c6e16.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/setup/accounts'
*/
RenderPageControllercac0c90e1cc3104a927ba448b49c6e16Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RenderPageControllercac0c90e1cc3104a927ba448b49c6e16.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RenderPageControllercac0c90e1cc3104a927ba448b49c6e16.form = RenderPageControllercac0c90e1cc3104a927ba448b49c6e16Form

/**
* Multiple routes resolve to \App\Http\Controllers\RenderPageController::RenderPageController, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `RenderPageController['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
const RenderPageController = {
    '/agents': RenderPageController0d7e397564ddf1e4f5234d37d8bd0502,
    '/agents/{agent}': RenderPageController50f73b146f88f0eae35ee1cb418e6246,
    '/accounts': RenderPageController577f898b9efe99e2813f63fd231bd8c7,
    '/inboxes': RenderPageController7b2eda49dbab55e777d154efbde5f8c5,
    '/inboxes/{inbox}': RenderPageController8a029ea37b546119e74bd8424e069293,
    '/chats': RenderPageController0d958d3c255923e9dcb1e53539810c55,
    '/files': RenderPageControllercf8038604388f6a9066b667c72667261,
    '/chats/new': RenderPageController8beedc4f25f7b92745906ae8c70fa222,
    '/chats/{inbox}': RenderPageController8cbd0cabef71d3c816e5861f9c63ffcc,
    '/chats/{inbox}/activity': RenderPageControllerffe4c18f38ad8c8796c4c31b141f646c,
    '/chats/{inbox}/subagents': RenderPageControllerba6289b7ea1c9bfcc18223f6e4d86ad7,
    '/chats/{inbox}/terminal': RenderPageController6fb0feeb6b88c919b5f1c7f55e37f7d6,
    '/chats/{inbox}/file-edits': RenderPageController712217f8c4082c05510ce9fc26137842,
    '/tasks': RenderPageControlleraefb1b9af2c8d8e723708dc6f7e19610,
    '/tasks/{task}': RenderPageControllera9210b42b2fb5ac9933186a51e3242ee,
    '/tasks/actors/{actor}': RenderPageController68b5ec8ec5f522e3420ee277c189a25a,
    '/plans': RenderPageController83d848119eb8adb7b24b034fc479d558,
    '/plans/{plan}': RenderPageControllera4c970029289c363c5033645c6099fac,
    '/rules': RenderPageController20e331f1c1a0df463f86305a40b59f54,
    '/rules/{rule}': RenderPageControllerccda14571d197a94a30496bf413fa222,
    '/notifications': RenderPageControllerd3f40fab60887a2723ab34bfa72648a2,
    '/notifications/{notification}': RenderPageController5450d3a7178b59f1a6789239cdf277dd,
    '/setup/connect': RenderPageController41b1c8e4b68b40ed629b8c9007c07da6,
    '/setup/folder': RenderPageController8ef2bd6268bbb00f3409f831a3caf365,
    '/setup/local': RenderPageControllerd54103e1b24d1bed6c4804e8ceb15a78,
    '/setup/connected': RenderPageControllera1cb6fce4028685d1382f76d72629fb8,
    '/setup/ready': RenderPageControllerf3f5e28bb4f01dd9a0fdffe051804222,
    '/projects': RenderPageController8f35706c95c06c991312479b995e49d2,
    '/projects/{project}': RenderPageController506e97b57d862c7a6e6006aa3bd3e3f3,
    '/integrations': RenderPageControllercd5d4833a70af27fab980be503914f72,
    '/integrations/{integration}': RenderPageControllerb8747c9ce612cefc7609a1ef6061afe1,
    '/setup/github': RenderPageController35144e75d0ac58218b89ea2dc690ea14,
    '/setup/github/command': RenderPageController5edddc7a0bb3dd4415358ccaa59bc5bf,
    '/setup/github/token': RenderPageControllerd31c5ad855ed998d6333b6ff0a6f008a,
    '/setup/github/repositories': RenderPageController8e568b141d263901a9b1d7932b52f179,
    '/setup/github/connecting': RenderPageController31ca468a82d00b004695234756c40489,
    '/comments': RenderPageController89f03a1c1a5da1963f637bc35077e7a1,
    '/comments/{comment}': RenderPageController5d64e47052aad5d85efb249d157cd762,
    '/reminders': RenderPageController527fc7526613b58ab9881c8780e1083c,
    '/reminders/{reminder}': RenderPageControllerc6f2f558e4364968ce0b3d041a796a42,
    '/skills': RenderPageController959dc9a14e4c2e5eec51ea9e4fbd8146,
    '/skills/{skill}': RenderPageControllerbc852ec7cdfd511d7803b46eb2795db1,
    '/profiles': RenderPageControllerd65df2d1a7654f6080c3201dacd92be8,
    '/profiles/{profile}': RenderPageController8b6e1f81889ab3c2709abf8f1ec457dc,
    '/documents': RenderPageControllerbd5e5e4a143392a0ec6ea16d35860190,
    '/documents/{document}': RenderPageController31fcaabd29cb1f797972cec330c8fe14,
    '/questions': RenderPageControllerbf02e0a3991e89fe8e293a0a7686829b,
    '/questions/{question}': RenderPageControllerea9aafeb8362f904298325d8f23301db,
    '/memories': RenderPageController9209cc78390ad987cdf09ddefca567f3,
    '/memories/{memory}': RenderPageControllerad0526064a106252f744c24040219d8b,
    '/scripts': RenderPageControllere01f7fa0166704d728762cc90ac64200,
    '/scripts/{script}': RenderPageController0ad67968511ca3af21ee49a65d71d031,
    '/login': RenderPageControllerb6041c76e8e1cd791f8f89d035d48611,
    '/login/code': RenderPageController9e779959ab583f8eda7eff35e243b367,
    '/login/backup-code': RenderPageController4793e5c19dcb25941f3eaebdd0a9b6ff,
    '/settings': RenderPageController4b87d2df7e3aa853f6720faea796e36c,
    '/settings/setups': RenderPageController100be6cc1b726aab22a24f2b4aba2d27,
    '/setup': RenderPageController2d4ca18360b2bcf78eaf4815fa03bc90,
    '/setup/name': RenderPageController2576cce028f9dcd8dc8bb74762cb8ed6,
    '/setup/email': RenderPageControllera55846d5f1003aa669ae414d7c4b0097,
    '/setup/password': RenderPageControllerf5df850eb43cc00fb8411aaef04f16b0,
    '/setup/security': RenderPageControllered8fc49a58c87f44d3594dd3483494fb,
    '/setup/scan': RenderPageController112a59f1fd9cb8e8608a2d9e8a43d3b8,
    '/setup/codes': RenderPageControllercfca07b5735baa0fc71e9ce24e74b463,
    '/setup/done': RenderPageControllere135de2945b3498e14b26cfa54e64adf,
    '/setup/accounts': RenderPageControllercac0c90e1cc3104a927ba448b49c6e16,
}

export default RenderPageController