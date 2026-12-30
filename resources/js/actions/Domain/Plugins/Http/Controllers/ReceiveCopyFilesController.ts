import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plugins\Http\Controllers\ReceiveCopyFilesController::__invoke
* @route '/plugins/{plugin}/copies/{copy}/files'
*/
const ReceiveCopyFilesController = (args: { plugin: string | number, copy: string | number } | [plugin: string | number, copy: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReceiveCopyFilesController.url(args, options),
    method: 'post',
})

ReceiveCopyFilesController.definition = {
    methods: ["post"],
    url: '/plugins/{plugin}/copies/{copy}/files',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\ReceiveCopyFilesController::__invoke
* @route '/plugins/{plugin}/copies/{copy}/files'
*/
ReceiveCopyFilesController.url = (args: { plugin: string | number, copy: string | number } | [plugin: string | number, copy: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            plugin: args[0],
            copy: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        plugin: args.plugin,
        copy: args.copy,
    }

    return ReceiveCopyFilesController.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{copy}', parsedArgs.copy.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plugins\Http\Controllers\ReceiveCopyFilesController::__invoke
* @route '/plugins/{plugin}/copies/{copy}/files'
*/
ReceiveCopyFilesController.post = (args: { plugin: string | number, copy: string | number } | [plugin: string | number, copy: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReceiveCopyFilesController.url(args, options),
    method: 'post',
})

export default ReceiveCopyFilesController