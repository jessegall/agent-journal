import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Texts\ShowTextFileController::__invoke
* @route '/uploads/texts/{type}/{record}/{folder}/{name}'
*/
const ShowTextFileController = (args: { type: string | number, record: string | number, folder: string | number, name: string | number } | [type: string | number, record: string | number, folder: string | number, name: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowTextFileController.url(args, options),
    method: 'get',
})

ShowTextFileController.definition = {
    methods: ["get","head"],
    url: '/uploads/texts/{type}/{record}/{folder}/{name}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Texts\ShowTextFileController::__invoke
* @route '/uploads/texts/{type}/{record}/{folder}/{name}'
*/
ShowTextFileController.url = (args: { type: string | number, record: string | number, folder: string | number, name: string | number } | [type: string | number, record: string | number, folder: string | number, name: string | number ], options?: RouteQueryOptions) => {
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

    return ShowTextFileController.definition.url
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
ShowTextFileController.get = (args: { type: string | number, record: string | number, folder: string | number, name: string | number } | [type: string | number, record: string | number, folder: string | number, name: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowTextFileController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Texts\ShowTextFileController::__invoke
* @route '/uploads/texts/{type}/{record}/{folder}/{name}'
*/
ShowTextFileController.head = (args: { type: string | number, record: string | number, folder: string | number, name: string | number } | [type: string | number, record: string | number, folder: string | number, name: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowTextFileController.url(args, options),
    method: 'head',
})

export default ShowTextFileController