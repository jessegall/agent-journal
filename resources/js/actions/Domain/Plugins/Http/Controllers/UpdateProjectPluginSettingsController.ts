import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plugins\Http\Controllers\UpdateProjectPluginSettingsController::__invoke
* @route '/plugins/{plugin}/projects/{project}/settings'
*/
const UpdateProjectPluginSettingsController = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateProjectPluginSettingsController.url(args, options),
    method: 'post',
})

UpdateProjectPluginSettingsController.definition = {
    methods: ["post"],
    url: '/plugins/{plugin}/projects/{project}/settings',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\UpdateProjectPluginSettingsController::__invoke
* @route '/plugins/{plugin}/projects/{project}/settings'
*/
UpdateProjectPluginSettingsController.url = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions) => {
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

    return UpdateProjectPluginSettingsController.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plugins\Http\Controllers\UpdateProjectPluginSettingsController::__invoke
* @route '/plugins/{plugin}/projects/{project}/settings'
*/
UpdateProjectPluginSettingsController.post = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateProjectPluginSettingsController.url(args, options),
    method: 'post',
})

export default UpdateProjectPluginSettingsController