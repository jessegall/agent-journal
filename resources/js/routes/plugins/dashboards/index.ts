import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Plugins\Http\Controllers\RefreshDashboardController::__invoke
* @route '/plugins/{plugin}/projects/{project}/dashboard'
*/
export const store = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/plugins/{plugin}/projects/{project}/dashboard',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\RefreshDashboardController::__invoke
* @route '/plugins/{plugin}/projects/{project}/dashboard'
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
* @see \Domain\Plugins\Http\Controllers\RefreshDashboardController::__invoke
* @route '/plugins/{plugin}/projects/{project}/dashboard'
*/
store.post = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/{project}/plugins/{plugin}'
*/
export const show = (args: { project: string | number, plugin: string | number } | [project: string | number, plugin: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/projects/{project}/plugins/{plugin}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/{project}/plugins/{plugin}'
*/
show.url = (args: { project: string | number, plugin: string | number } | [project: string | number, plugin: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            project: args[0],
            plugin: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        project: args.project,
        plugin: args.plugin,
    }

    return show.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/{project}/plugins/{plugin}'
*/
show.get = (args: { project: string | number, plugin: string | number } | [project: string | number, plugin: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/projects/{project}/plugins/{plugin}'
*/
show.head = (args: { project: string | number, plugin: string | number } | [project: string | number, plugin: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const dashboards = {
    store: Object.assign(store, store),
    show: Object.assign(show, show),
}

export default dashboards