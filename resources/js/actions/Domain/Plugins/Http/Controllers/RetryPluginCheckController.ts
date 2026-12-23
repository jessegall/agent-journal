import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plugins\Http\Controllers\RetryPluginCheckController::__invoke
* @route '/plugins/{plugin}/checks/{run}/retry'
*/
const RetryPluginCheckController = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RetryPluginCheckController.url(args, options),
    method: 'post',
})

RetryPluginCheckController.definition = {
    methods: ["post"],
    url: '/plugins/{plugin}/checks/{run}/retry',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\RetryPluginCheckController::__invoke
* @route '/plugins/{plugin}/checks/{run}/retry'
*/
RetryPluginCheckController.url = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions) => {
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

    return RetryPluginCheckController.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plugins\Http\Controllers\RetryPluginCheckController::__invoke
* @route '/plugins/{plugin}/checks/{run}/retry'
*/
RetryPluginCheckController.post = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RetryPluginCheckController.url(args, options),
    method: 'post',
})

export default RetryPluginCheckController