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
* @see \Domain\Plugins\Http\Controllers\UpdateProjectPluginController::__invoke
* @route '/plugins/{plugin}/projects/{project}/update/{release}'
*/
export const apply = (args: { plugin: string | number, project: string | number, release: string | number } | [plugin: string | number, project: string | number, release: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: apply.url(args, options),
    method: 'post',
})

apply.definition = {
    methods: ["post"],
    url: '/plugins/{plugin}/projects/{project}/update/{release}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\UpdateProjectPluginController::__invoke
* @route '/plugins/{plugin}/projects/{project}/update/{release}'
*/
apply.url = (args: { plugin: string | number, project: string | number, release: string | number } | [plugin: string | number, project: string | number, release: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            plugin: args[0],
            project: args[1],
            release: args[2],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        plugin: args.plugin,
        project: args.project,
        release: args.release,
    }

    return apply.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{project}', parsedArgs.project.toString())
            .replace('{release}', parsedArgs.release.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plugins\Http\Controllers\UpdateProjectPluginController::__invoke
* @route '/plugins/{plugin}/projects/{project}/update/{release}'
*/
apply.post = (args: { plugin: string | number, project: string | number, release: string | number } | [plugin: string | number, project: string | number, release: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: apply.url(args, options),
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

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/projects/{project}/update/{release}'
*/
export const update = (args: { plugin: string | number, project: string | number, release: string | number } | [plugin: string | number, project: string | number, release: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: update.url(args, options),
    method: 'get',
})

update.definition = {
    methods: ["get","head"],
    url: '/plugins/{plugin}/projects/{project}/update/{release}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/projects/{project}/update/{release}'
*/
update.url = (args: { plugin: string | number, project: string | number, release: string | number } | [plugin: string | number, project: string | number, release: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            plugin: args[0],
            project: args[1],
            release: args[2],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        plugin: args.plugin,
        project: args.project,
        release: args.release,
    }

    return update.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{project}', parsedArgs.project.toString())
            .replace('{release}', parsedArgs.release.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/projects/{project}/update/{release}'
*/
update.get = (args: { plugin: string | number, project: string | number, release: string | number } | [plugin: string | number, project: string | number, release: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: update.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/projects/{project}/update/{release}'
*/
update.head = (args: { plugin: string | number, project: string | number, release: string | number } | [plugin: string | number, project: string | number, release: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: update.url(args, options),
    method: 'head',
})

const projects = {
    settings: Object.assign(settings, settings),
    apply: Object.assign(apply, apply),
    show: Object.assign(show, show),
    update: Object.assign(update, update),
}

export default projects