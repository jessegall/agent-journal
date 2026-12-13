import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\StartScriptChatController::__invoke
* @see domain/Chat/src/Http/Controllers/StartScriptChatController.php:32
* @route '/scripts/{script}/chat'
*/
export const store = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/scripts/{script}/chat',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\StartScriptChatController::__invoke
* @see domain/Chat/src/Http/Controllers/StartScriptChatController.php:32
* @route '/scripts/{script}/chat'
*/
store.url = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return store.definition.url
            .replace('{script}', parsedArgs.script.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\StartScriptChatController::__invoke
* @see domain/Chat/src/Http/Controllers/StartScriptChatController.php:32
* @route '/scripts/{script}/chat'
*/
store.post = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see app/Http/Controllers/RenderPageController.php:24
* @route '/scripts/{script}/chat/start'
*/
export const start = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: start.url(args, options),
    method: 'get',
})

start.definition = {
    methods: ["get","head"],
    url: '/scripts/{script}/chat/start',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see app/Http/Controllers/RenderPageController.php:24
* @route '/scripts/{script}/chat/start'
*/
start.url = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return start.definition.url
            .replace('{script}', parsedArgs.script.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see app/Http/Controllers/RenderPageController.php:24
* @route '/scripts/{script}/chat/start'
*/
start.get = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: start.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see app/Http/Controllers/RenderPageController.php:24
* @route '/scripts/{script}/chat/start'
*/
start.head = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: start.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see app/Http/Controllers/RenderPageController.php:24
* @route '/scripts/{script}/chat/{inbox}'
*/
export const show = (args: { script: string | number, inbox: string | number } | [script: string | number, inbox: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/scripts/{script}/chat/{inbox}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see app/Http/Controllers/RenderPageController.php:24
* @route '/scripts/{script}/chat/{inbox}'
*/
show.url = (args: { script: string | number, inbox: string | number } | [script: string | number, inbox: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            script: args[0],
            inbox: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        script: args.script,
        inbox: args.inbox,
    }

    return show.definition.url
            .replace('{script}', parsedArgs.script.toString())
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see app/Http/Controllers/RenderPageController.php:24
* @route '/scripts/{script}/chat/{inbox}'
*/
show.get = (args: { script: string | number, inbox: string | number } | [script: string | number, inbox: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see app/Http/Controllers/RenderPageController.php:24
* @route '/scripts/{script}/chat/{inbox}'
*/
show.head = (args: { script: string | number, inbox: string | number } | [script: string | number, inbox: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const chat = {
    store: Object.assign(store, store),
    start: Object.assign(start, start),
    show: Object.assign(show, show),
}

export default chat