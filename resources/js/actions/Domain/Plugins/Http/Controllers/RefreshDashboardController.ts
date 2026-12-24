import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plugins\Http\Controllers\RefreshDashboardController::__invoke
* @route '/plugins/{plugin}/projects/{project}/dashboard'
*/
const RefreshDashboardController = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RefreshDashboardController.url(args, options),
    method: 'post',
})

RefreshDashboardController.definition = {
    methods: ["post"],
    url: '/plugins/{plugin}/projects/{project}/dashboard',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\RefreshDashboardController::__invoke
* @route '/plugins/{plugin}/projects/{project}/dashboard'
*/
RefreshDashboardController.url = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions) => {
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

    return RefreshDashboardController.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plugins\Http\Controllers\RefreshDashboardController::__invoke
* @route '/plugins/{plugin}/projects/{project}/dashboard'
*/
RefreshDashboardController.post = (args: { plugin: string | number, project: string | number } | [plugin: string | number, project: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RefreshDashboardController.url(args, options),
    method: 'post',
})

export default RefreshDashboardController