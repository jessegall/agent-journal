import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Records\ReturnToShareController::__invoke
* @route '/records/{type}/{id}/share-return'
*/
const ReturnToShareController = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ReturnToShareController.url(args, options),
    method: 'get',
})

ReturnToShareController.definition = {
    methods: ["get","head"],
    url: '/records/{type}/{id}/share-return',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Records\ReturnToShareController::__invoke
* @route '/records/{type}/{id}/share-return'
*/
ReturnToShareController.url = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            type: args[0],
            id: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        type: args.type,
        id: args.id,
    }

    return ReturnToShareController.definition.url
            .replace('{type}', parsedArgs.type.toString())
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Records\ReturnToShareController::__invoke
* @route '/records/{type}/{id}/share-return'
*/
ReturnToShareController.get = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ReturnToShareController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Records\ReturnToShareController::__invoke
* @route '/records/{type}/{id}/share-return'
*/
ReturnToShareController.head = (args: { type: string | number, id: string | number } | [type: string | number, id: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ReturnToShareController.url(args, options),
    method: 'head',
})

export default ReturnToShareController