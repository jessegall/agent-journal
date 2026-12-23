import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plugins\Http\Controllers\StartPluginCheckController::__invoke
* @route '/plugins/{plugin}/projects/{project}/checks'
*/
const StartPluginCheckController = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartPluginCheckController.url(args, options),
    method: 'post',
})

StartPluginCheckController.definition = {
    methods: ["post"],
    url: '/plugins/{plugin}/projects/{project}/checks',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\StartPluginCheckController::__invoke
* @route '/plugins/{plugin}/projects/{project}/checks'
*/
StartPluginCheckController.url = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions) => {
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

    return StartPluginCheckController.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plugins\Http\Controllers\StartPluginCheckController::__invoke
* @route '/plugins/{plugin}/projects/{project}/checks'
*/
StartPluginCheckController.post = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartPluginCheckController.url(args, options),
    method: 'post',
})

export default StartPluginCheckController