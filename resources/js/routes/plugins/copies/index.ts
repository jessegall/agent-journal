import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Plugins\Http\Controllers\ReceiveCopyFilesController::__invoke
* @route '/plugins/{plugin}/copies/{copy}/files'
*/
export const files = (args: { plugin: string | number, copy: string | number } | [plugin: string | number, copy: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: files.url(args, options),
    method: 'post',
})

files.definition = {
    methods: ["post"],
    url: '/plugins/{plugin}/copies/{copy}/files',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\ReceiveCopyFilesController::__invoke
* @route '/plugins/{plugin}/copies/{copy}/files'
*/
files.url = (args: { plugin: string | number, copy: string | number } | [plugin: string | number, copy: string | number ], options?: RouteQueryOptions) => {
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

    return files.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{copy}', parsedArgs.copy.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plugins\Http\Controllers\ReceiveCopyFilesController::__invoke
* @route '/plugins/{plugin}/copies/{copy}/files'
*/
files.post = (args: { plugin: string | number, copy: string | number } | [plugin: string | number, copy: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: files.url(args, options),
    method: 'post',
})

const copies = {
    files: Object.assign(files, files),
}

export default copies