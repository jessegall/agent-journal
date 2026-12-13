import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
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
* @see \Domain\Instructions\Http\Controllers\DownloadUserInstructionController::__invoke
* @route '/instructions/{instruction}/download'
*/
export const download = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: download.url(args, options),
    method: 'get',
})

download.definition = {
    methods: ["get","head"],
    url: '/instructions/{instruction}/download',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Instructions\Http\Controllers\DownloadUserInstructionController::__invoke
* @route '/instructions/{instruction}/download'
*/
download.url = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return download.definition.url
            .replace('{instruction}', parsedArgs.instruction.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Instructions\Http\Controllers\DownloadUserInstructionController::__invoke
* @route '/instructions/{instruction}/download'
*/
download.get = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: download.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Instructions\Http\Controllers\DownloadUserInstructionController::__invoke
* @route '/instructions/{instruction}/download'
*/
download.head = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: download.url(args, options),
    method: 'head',
})

const instructions = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
    upload: Object.assign(upload, upload),
    download: Object.assign(download, download),
}

export default instructions