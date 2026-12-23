import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plugins\Http\Controllers\UpdateProjectPluginController::__invoke
* @route '/plugins/{plugin}/projects/{project}/update/{release}'
*/
const UpdateProjectPluginController = (args: { plugin: string | number, project: string | number, release: string | number } | [plugin: string | number, project: string | number, release: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateProjectPluginController.url(args, options),
    method: 'post',
})

UpdateProjectPluginController.definition = {
    methods: ["post"],
    url: '/plugins/{plugin}/projects/{project}/update/{release}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\UpdateProjectPluginController::__invoke
* @route '/plugins/{plugin}/projects/{project}/update/{release}'
*/
UpdateProjectPluginController.url = (args: { plugin: string | number, project: string | number, release: string | number } | [plugin: string | number, project: string | number, release: string | number ], options?: RouteQueryOptions) => {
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

    return UpdateProjectPluginController.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{project}', parsedArgs.project.toString())
            .replace('{release}', parsedArgs.release.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plugins\Http\Controllers\UpdateProjectPluginController::__invoke
* @route '/plugins/{plugin}/projects/{project}/update/{release}'
*/
UpdateProjectPluginController.post = (args: { plugin: string | number, project: string | number, release: string | number } | [plugin: string | number, project: string | number, release: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateProjectPluginController.url(args, options),
    method: 'post',
})

export default UpdateProjectPluginController