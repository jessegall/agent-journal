import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/subagents'
*/
const OpenChildCardControllerba6289b7ea1c9bfcc18223f6e4d86ad7 = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenChildCardControllerba6289b7ea1c9bfcc18223f6e4d86ad7.url(args, options),
    method: 'get',
})

OpenChildCardControllerba6289b7ea1c9bfcc18223f6e4d86ad7.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/subagents',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/subagents'
*/
OpenChildCardControllerba6289b7ea1c9bfcc18223f6e4d86ad7.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return OpenChildCardControllerba6289b7ea1c9bfcc18223f6e4d86ad7.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/subagents'
*/
OpenChildCardControllerba6289b7ea1c9bfcc18223f6e4d86ad7.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenChildCardControllerba6289b7ea1c9bfcc18223f6e4d86ad7.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/subagents'
*/
OpenChildCardControllerba6289b7ea1c9bfcc18223f6e4d86ad7.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: OpenChildCardControllerba6289b7ea1c9bfcc18223f6e4d86ad7.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/settings'
*/
const OpenChildCardController440a0f6a337e9f8ce717cef055e79314 = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenChildCardController440a0f6a337e9f8ce717cef055e79314.url(args, options),
    method: 'get',
})

OpenChildCardController440a0f6a337e9f8ce717cef055e79314.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/settings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/settings'
*/
OpenChildCardController440a0f6a337e9f8ce717cef055e79314.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return OpenChildCardController440a0f6a337e9f8ce717cef055e79314.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/settings'
*/
OpenChildCardController440a0f6a337e9f8ce717cef055e79314.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenChildCardController440a0f6a337e9f8ce717cef055e79314.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/settings'
*/
OpenChildCardController440a0f6a337e9f8ce717cef055e79314.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: OpenChildCardController440a0f6a337e9f8ce717cef055e79314.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/integrations'
*/
const OpenChildCardControllerfca242acc9a9fa74d262a0cddceab120 = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenChildCardControllerfca242acc9a9fa74d262a0cddceab120.url(args, options),
    method: 'get',
})

OpenChildCardControllerfca242acc9a9fa74d262a0cddceab120.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/integrations',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/integrations'
*/
OpenChildCardControllerfca242acc9a9fa74d262a0cddceab120.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return OpenChildCardControllerfca242acc9a9fa74d262a0cddceab120.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/integrations'
*/
OpenChildCardControllerfca242acc9a9fa74d262a0cddceab120.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenChildCardControllerfca242acc9a9fa74d262a0cddceab120.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/integrations'
*/
OpenChildCardControllerfca242acc9a9fa74d262a0cddceab120.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: OpenChildCardControllerfca242acc9a9fa74d262a0cddceab120.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/automations'
*/
const OpenChildCardControllerf672f01ae71ab22dff4ce7453ec72f03 = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenChildCardControllerf672f01ae71ab22dff4ce7453ec72f03.url(args, options),
    method: 'get',
})

OpenChildCardControllerf672f01ae71ab22dff4ce7453ec72f03.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}/automations',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/automations'
*/
OpenChildCardControllerf672f01ae71ab22dff4ce7453ec72f03.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return OpenChildCardControllerf672f01ae71ab22dff4ce7453ec72f03.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/automations'
*/
OpenChildCardControllerf672f01ae71ab22dff4ce7453ec72f03.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenChildCardControllerf672f01ae71ab22dff4ce7453ec72f03.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\OpenChildCardController::__invoke
* @route '/chats/{inbox}/automations'
*/
OpenChildCardControllerf672f01ae71ab22dff4ce7453ec72f03.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: OpenChildCardControllerf672f01ae71ab22dff4ce7453ec72f03.url(args, options),
    method: 'head',
})

/**
* Multiple routes resolve to \App\Http\Controllers\OpenChildCardController::OpenChildCardController, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `OpenChildCardController['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
const OpenChildCardController = {
    '/chats/{inbox}/subagents': OpenChildCardControllerba6289b7ea1c9bfcc18223f6e4d86ad7,
    '/chats/{inbox}/settings': OpenChildCardController440a0f6a337e9f8ce717cef055e79314,
    '/chats/{inbox}/integrations': OpenChildCardControllerfca242acc9a9fa74d262a0cddceab120,
    '/chats/{inbox}/automations': OpenChildCardControllerf672f01ae71ab22dff4ce7453ec72f03,
}

export default OpenChildCardController