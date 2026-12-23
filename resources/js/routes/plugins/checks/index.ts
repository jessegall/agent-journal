import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Plugins\Http\Controllers\StartPluginCheckController::__invoke
* @route '/plugins/{plugin}/projects/{project}/checks'
*/
export const store = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/plugins/{plugin}/projects/{project}/checks',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\StartPluginCheckController::__invoke
* @route '/plugins/{plugin}/projects/{project}/checks'
*/
store.url = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            plugin: args[0],
            project: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        plugin: args.plugin,
        project: args.project,
    }

    return store.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plugins\Http\Controllers\StartPluginCheckController::__invoke
* @route '/plugins/{plugin}/projects/{project}/checks'
*/
store.post = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plugins\Http\Controllers\RetryPluginCheckController::__invoke
* @route '/plugins/{plugin}/checks/{run}/retry'
*/
export const retry = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retry.url(args, options),
    method: 'post',
})

retry.definition = {
    methods: ["post"],
    url: '/plugins/{plugin}/checks/{run}/retry',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\RetryPluginCheckController::__invoke
* @route '/plugins/{plugin}/checks/{run}/retry'
*/
retry.url = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions) => {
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

    return retry.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plugins\Http\Controllers\RetryPluginCheckController::__invoke
* @route '/plugins/{plugin}/checks/{run}/retry'
*/
retry.post = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retry.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plugins\Http\Controllers\ReceiveFolderFilesController::__invoke
* @route '/plugins/{plugin}/checks/{run}/files'
*/
export const files = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: files.url(args, options),
    method: 'post',
})

files.definition = {
    methods: ["post"],
    url: '/plugins/{plugin}/checks/{run}/files',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\ReceiveFolderFilesController::__invoke
* @route '/plugins/{plugin}/checks/{run}/files'
*/
files.url = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions) => {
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

    return files.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plugins\Http\Controllers\ReceiveFolderFilesController::__invoke
* @route '/plugins/{plugin}/checks/{run}/files'
*/
files.post = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: files.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/checks/{run}'
*/
export const show = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/plugins/{plugin}/checks/{run}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/checks/{run}'
*/
show.url = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions) => {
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

    return show.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/checks/{run}'
*/
show.get = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/checks/{run}'
*/
show.head = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const checks = {
    store: Object.assign(store, store),
    retry: Object.assign(retry, retry),
    files: Object.assign(files, files),
    show: Object.assign(show, show),
}

export default checks