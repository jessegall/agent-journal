import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Plugins\Http\Controllers\UpdateProjectPluginSettingsController::__invoke
* @route '/plugins/{plugin}/projects/{project}/settings'
*/
export const settings = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: settings.url(args, options),
    method: 'post',
})

settings.definition = {
    methods: ["post"],
    url: '/plugins/{plugin}/projects/{project}/settings',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\UpdateProjectPluginSettingsController::__invoke
* @route '/plugins/{plugin}/projects/{project}/settings'
*/
settings.url = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions) => {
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

    return settings.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plugins\Http\Controllers\UpdateProjectPluginSettingsController::__invoke
* @route '/plugins/{plugin}/projects/{project}/settings'
*/
settings.post = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: settings.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/projects/{project}'
*/
export const show = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/plugins/{plugin}/projects/{project}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/projects/{project}'
*/
show.url = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions) => {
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

    return show.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/projects/{project}'
*/
show.get = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/projects/{project}'
*/
show.head = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const projects = {
    settings: Object.assign(settings, settings),
    show: Object.assign(show, show),
}

export default projects