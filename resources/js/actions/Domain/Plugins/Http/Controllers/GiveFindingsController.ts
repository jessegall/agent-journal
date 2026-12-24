import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plugins\Http\Controllers\GiveFindingsController::__invoke
* @route '/plugins/{plugin}/checks/{run}/findings'
*/
const GiveFindingsController = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: GiveFindingsController.url(args, options),
    method: 'post',
})

GiveFindingsController.definition = {
    methods: ["post"],
    url: '/plugins/{plugin}/checks/{run}/findings',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\GiveFindingsController::__invoke
* @route '/plugins/{plugin}/checks/{run}/findings'
*/
GiveFindingsController.url = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions) => {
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

    return GiveFindingsController.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plugins\Http\Controllers\GiveFindingsController::__invoke
* @route '/plugins/{plugin}/checks/{run}/findings'
*/
GiveFindingsController.post = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: GiveFindingsController.url(args, options),
    method: 'post',
})

export default GiveFindingsController