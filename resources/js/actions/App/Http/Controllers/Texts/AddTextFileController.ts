import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Texts\AddTextFileController::__invoke
* @route '/uploads/texts/{type}/{record}'
*/
const AddTextFileController = (args: { type: string | number, record: string | number } | [type: string | number, record: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AddTextFileController.url(args, options),
    method: 'post',
})

AddTextFileController.definition = {
    methods: ["post"],
    url: '/uploads/texts/{type}/{record}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Texts\AddTextFileController::__invoke
* @route '/uploads/texts/{type}/{record}'
*/
AddTextFileController.url = (args: { type: string | number, record: string | number } | [type: string | number, record: string | number ], options?: RouteQueryOptions) => {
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

    return AddTextFileController.definition.url
            .replace('{type}', parsedArgs.type.toString())
            .replace('{record}', parsedArgs.record.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Texts\AddTextFileController::__invoke
* @route '/uploads/texts/{type}/{record}'
*/
AddTextFileController.post = (args: { type: string | number, record: string | number } | [type: string | number, record: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: AddTextFileController.url(args, options),
    method: 'post',
})

export default AddTextFileController