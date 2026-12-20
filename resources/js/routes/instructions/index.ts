import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
import builtInE09bf9 from './built-in'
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
* @route '/instructions/{instruction}/history'
*/
export const history = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: history.url(args, options),
    method: 'get',
})

history.definition = {
    methods: ["get","head"],
    url: '/instructions/{instruction}/history',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/{instruction}/history'
*/
history.url = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return history.definition.url
            .replace('{instruction}', parsedArgs.instruction.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/{instruction}/history'
*/
history.get = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: history.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/{instruction}/history'
*/
history.head = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: history.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/{instruction}/comments'
*/
export const comments = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: comments.url(args, options),
    method: 'get',
})

comments.definition = {
    methods: ["get","head"],
    url: '/instructions/{instruction}/comments',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/{instruction}/comments'
*/
comments.url = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return comments.definition.url
            .replace('{instruction}', parsedArgs.instruction.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/{instruction}/comments'
*/
comments.get = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: comments.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/{instruction}/comments'
*/
comments.head = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: comments.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/{instruction}/details'
*/
export const details = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: details.url(args, options),
    method: 'get',
})

details.definition = {
    methods: ["get","head"],
    url: '/instructions/{instruction}/details',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/{instruction}/details'
*/
details.url = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return details.definition.url
            .replace('{instruction}', parsedArgs.instruction.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/{instruction}/details'
*/
details.get = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: details.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/{instruction}/details'
*/
details.head = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: details.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/{instruction}/revisions/{revision}'
*/
export const revision = (args: { instruction: string | number, revision: string | number } | [instruction: string | number, revision: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: revision.url(args, options),
    method: 'get',
})

revision.definition = {
    methods: ["get","head"],
    url: '/instructions/{instruction}/revisions/{revision}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/{instruction}/revisions/{revision}'
*/
revision.url = (args: { instruction: string | number, revision: string | number } | [instruction: string | number, revision: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            instruction: args[0],
            revision: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        instruction: args.instruction,
        revision: args.revision,
    }

    return revision.definition.url
            .replace('{instruction}', parsedArgs.instruction.toString())
            .replace('{revision}', parsedArgs.revision.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/{instruction}/revisions/{revision}'
*/
revision.get = (args: { instruction: string | number, revision: string | number } | [instruction: string | number, revision: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: revision.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/instructions/{instruction}/revisions/{revision}'
*/
revision.head = (args: { instruction: string | number, revision: string | number } | [instruction: string | number, revision: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: revision.url(args, options),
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
    history: Object.assign(history, history),
    comments: Object.assign(comments, comments),
    details: Object.assign(details, details),
    revision: Object.assign(revision, revision),
    builtIn: Object.assign(builtIn, builtInE09bf9),
}

export default instructions