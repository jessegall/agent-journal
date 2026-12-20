import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Texts\AddTextFileController::__invoke
* @route '/uploads/texts/{type}/{record}'
*/
export const add = (args: { type: string | number, record: string | number } | [type: string | number, record: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: add.url(args, options),
    method: 'post',
})

add.definition = {
    methods: ["post"],
    url: '/uploads/texts/{type}/{record}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Texts\AddTextFileController::__invoke
* @route '/uploads/texts/{type}/{record}'
*/
add.url = (args: { type: string | number, record: string | number } | [type: string | number, record: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            type: args[0],
            record: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        type: args.type,
        record: args.record,
    }

    return add.definition.url
            .replace('{type}', parsedArgs.type.toString())
            .replace('{record}', parsedArgs.record.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Texts\AddTextFileController::__invoke
* @route '/uploads/texts/{type}/{record}'
*/
add.post = (args: { type: string | number, record: string | number } | [type: string | number, record: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: add.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Texts\ShowTextFileController::__invoke
* @route '/uploads/texts/{type}/{record}/{folder}/{name}'
*/
export const show = (args: { type: string | number, record: string | number, folder: string | number, name: string | number } | [type: string | number, record: string | number, folder: string | number, name: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/uploads/texts/{type}/{record}/{folder}/{name}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Texts\ShowTextFileController::__invoke
* @route '/uploads/texts/{type}/{record}/{folder}/{name}'
*/
show.url = (args: { type: string | number, record: string | number, folder: string | number, name: string | number } | [type: string | number, record: string | number, folder: string | number, name: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            type: args[0],
            record: args[1],
            folder: args[2],
            name: args[3],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        type: args.type,
        record: args.record,
        folder: args.folder,
        name: args.name,
    }

    return show.definition.url
            .replace('{type}', parsedArgs.type.toString())
            .replace('{record}', parsedArgs.record.toString())
            .replace('{folder}', parsedArgs.folder.toString())
            .replace('{name}', parsedArgs.name.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Texts\ShowTextFileController::__invoke
* @route '/uploads/texts/{type}/{record}/{folder}/{name}'
*/
show.get = (args: { type: string | number, record: string | number, folder: string | number, name: string | number } | [type: string | number, record: string | number, folder: string | number, name: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Texts\ShowTextFileController::__invoke
* @route '/uploads/texts/{type}/{record}/{folder}/{name}'
*/
show.head = (args: { type: string | number, record: string | number, folder: string | number, name: string | number } | [type: string | number, record: string | number, folder: string | number, name: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const files = {
    add: Object.assign(add, add),
    show: Object.assign(show, show),
}

export default files