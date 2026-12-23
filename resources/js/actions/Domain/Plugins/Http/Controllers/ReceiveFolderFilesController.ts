import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plugins\Http\Controllers\ReceiveFolderFilesController::__invoke
* @route '/plugins/{plugin}/checks/{run}/files'
*/
const ReceiveFolderFilesController = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReceiveFolderFilesController.url(args, options),
    method: 'post',
})

ReceiveFolderFilesController.definition = {
    methods: ["post"],
    url: '/plugins/{plugin}/checks/{run}/files',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\ReceiveFolderFilesController::__invoke
* @route '/plugins/{plugin}/checks/{run}/files'
*/
ReceiveFolderFilesController.url = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            plugin: args[0],
            run: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        plugin: args.plugin,
        run: args.run,
    }

    return ReceiveFolderFilesController.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plugins\Http\Controllers\ReceiveFolderFilesController::__invoke
* @route '/plugins/{plugin}/checks/{run}/files'
*/
ReceiveFolderFilesController.post = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReceiveFolderFilesController.url(args, options),
    method: 'post',
})

export default ReceiveFolderFilesController