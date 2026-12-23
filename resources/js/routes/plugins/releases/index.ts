import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Plugins\Http\Controllers\StagePluginReleaseController::__invoke
* @route '/plugins'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/plugins',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\StagePluginReleaseController::__invoke
* @route '/plugins'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \Domain\Plugins\Http\Controllers\StagePluginReleaseController::__invoke
* @route '/plugins'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \Domain\Plugins\Http\Controllers\ApprovePluginReleaseController::__invoke
* @route '/plugins/{plugin}/releases/{release}'
*/
export const approve = (args: { plugin: string | number, release: string | number } | [plugin: string | number, release: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approve.url(args, options),
    method: 'post',
})

approve.definition = {
    methods: ["post"],
    url: '/plugins/{plugin}/releases/{release}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\ApprovePluginReleaseController::__invoke
* @route '/plugins/{plugin}/releases/{release}'
*/
approve.url = (args: { plugin: string | number, release: string | number } | [plugin: string | number, release: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            plugin: args[0],
            release: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        plugin: args.plugin,
        release: args.release,
    }

    return approve.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{release}', parsedArgs.release.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plugins\Http\Controllers\ApprovePluginReleaseController::__invoke
* @route '/plugins/{plugin}/releases/{release}'
*/
approve.post = (args: { plugin: string | number, release: string | number } | [plugin: string | number, release: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approve.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/releases/{release}'
*/
export const show = (args: { plugin: string | number, release: string | number } | [plugin: string | number, release: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/plugins/{plugin}/releases/{release}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/releases/{release}'
*/
show.url = (args: { plugin: string | number, release: string | number } | [plugin: string | number, release: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            plugin: args[0],
            release: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        plugin: args.plugin,
        release: args.release,
    }

    return show.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{release}', parsedArgs.release.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/releases/{release}'
*/
show.get = (args: { plugin: string | number, release: string | number } | [plugin: string | number, release: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/releases/{release}'
*/
show.head = (args: { plugin: string | number, release: string | number } | [plugin: string | number, release: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const releases = {
    store: Object.assign(store, store),
    approve: Object.assign(approve, approve),
    show: Object.assign(show, show),
}

export default releases