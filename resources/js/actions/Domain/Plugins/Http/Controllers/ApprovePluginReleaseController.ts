import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plugins\Http\Controllers\ApprovePluginReleaseController::__invoke
* @route '/plugins/{plugin}/releases/{release}'
*/
const ApprovePluginReleaseController = (args: { plugin: string | number, release: string | number } | [plugin: string | number, release: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApprovePluginReleaseController.url(args, options),
    method: 'post',
})

ApprovePluginReleaseController.definition = {
    methods: ["post"],
    url: '/plugins/{plugin}/releases/{release}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\ApprovePluginReleaseController::__invoke
* @route '/plugins/{plugin}/releases/{release}'
*/
ApprovePluginReleaseController.url = (args: { plugin: string | number, release: string | number } | [plugin: string | number, release: string | number ], options?: RouteQueryOptions) => {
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

    return ApprovePluginReleaseController.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{release}', parsedArgs.release.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plugins\Http\Controllers\ApprovePluginReleaseController::__invoke
* @route '/plugins/{plugin}/releases/{release}'
*/
ApprovePluginReleaseController.post = (args: { plugin: string | number, release: string | number } | [plugin: string | number, release: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ApprovePluginReleaseController.url(args, options),
    method: 'post',
})

export default ApprovePluginReleaseController