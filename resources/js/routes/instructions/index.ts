import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Instructions\Http\Controllers\UploadUserInstructionsController::__invoke
* @route '/instructions/uploads'
*/
export const upload = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: upload.url(options),
    method: 'post',
})

upload.definition = {
    methods: ["post"],
    url: '/instructions/uploads',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Instructions\Http\Controllers\UploadUserInstructionsController::__invoke
* @route '/instructions/uploads'
*/
upload.url = (options?: RouteQueryOptions) => {
    return upload.definition.url + queryParams(options)
}

/**
* @see \Domain\Instructions\Http\Controllers\UploadUserInstructionsController::__invoke
* @route '/instructions/uploads'
*/
upload.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: upload.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/instructions',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/{instruction}'
*/
export const show = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/instructions/{instruction}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/{instruction}'
*/
show.url = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return show.definition.url
            .replace('{instruction}', parsedArgs.instruction.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/{instruction}'
*/
show.get = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/{instruction}'
*/
show.head = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/built-in/{piece}'
*/
export const builtIn = (args: { piece: string | number } | [piece: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: builtIn.url(args, options),
    method: 'get',
})

builtIn.definition = {
    methods: ["get","head"],
    url: '/instructions/built-in/{piece}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/built-in/{piece}'
*/
builtIn.url = (args: { piece: string | number } | [piece: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { piece: args }
    }

    if (Array.isArray(args)) {
        args = {
            piece: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        piece: args.piece,
    }

    return builtIn.definition.url
            .replace('{piece}', parsedArgs.piece.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/built-in/{piece}'
*/
builtIn.get = (args: { piece: string | number } | [piece: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: builtIn.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/built-in/{piece}'
*/
builtIn.head = (args: { piece: string | number } | [piece: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: builtIn.url(args, options),
    method: 'head',
})

const instructions = {
    upload: Object.assign(upload, upload),
    index: Object.assign(index, index),
    show: Object.assign(show, show),
    builtIn: Object.assign(builtIn, builtIn),
}

export default instructions