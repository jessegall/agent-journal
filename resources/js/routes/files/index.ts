import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\ShowFileContentController::__invoke
* @route '/files/{upload}/content'
*/
export const content = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: content.url(args, options),
    method: 'get',
})

content.definition = {
    methods: ["get","head"],
    url: '/files/{upload}/content',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Controllers\ShowFileContentController::__invoke
* @route '/files/{upload}/content'
*/
content.url = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { upload: args }
    }

    if (Array.isArray(args)) {
        args = {
            upload: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        upload: args.upload,
    }

    return content.definition.url
            .replace('{upload}', parsedArgs.upload.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\ShowFileContentController::__invoke
* @route '/files/{upload}/content'
*/
content.get = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: content.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Controllers\ShowFileContentController::__invoke
* @route '/files/{upload}/content'
*/
content.head = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: content.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/files'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/files',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/files'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/files'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/files'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/files/{upload}'
*/
export const show = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/files/{upload}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/files/{upload}'
*/
show.url = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { upload: args }
    }

    if (Array.isArray(args)) {
        args = {
            upload: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        upload: args.upload,
    }

    return show.definition.url
            .replace('{upload}', parsedArgs.upload.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/files/{upload}'
*/
show.get = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/files/{upload}'
*/
show.head = (args: { upload: string | number } | [upload: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const files = {
    content: Object.assign(content, content),
    index: Object.assign(index, index),
    show: Object.assign(show, show),
}

export default files