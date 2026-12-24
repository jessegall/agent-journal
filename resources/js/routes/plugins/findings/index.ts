import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Plugins\Http\Controllers\GiveFindingsController::__invoke
* @route '/plugins/{plugin}/checks/{run}/findings'
*/
export const give = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: give.url(args, options),
    method: 'post',
})

give.definition = {
    methods: ["post"],
    url: '/plugins/{plugin}/checks/{run}/findings',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plugins\Http\Controllers\GiveFindingsController::__invoke
* @route '/plugins/{plugin}/checks/{run}/findings'
*/
give.url = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions) => {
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

    return give.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plugins\Http\Controllers\GiveFindingsController::__invoke
* @route '/plugins/{plugin}/checks/{run}/findings'
*/
give.post = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: give.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/checks/{run}/findings'
*/
export const index = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(args, options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/plugins/{plugin}/checks/{run}/findings',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/checks/{run}/findings'
*/
index.url = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions) => {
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

    return index.definition.url
            .replace('{plugin}', parsedArgs.plugin.toString())
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/checks/{run}/findings'
*/
index.get = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/plugins/{plugin}/checks/{run}/findings'
*/
index.head = (args: { plugin: string | number, run: string | number } | [plugin: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(args, options),
    method: 'head',
})

const findings = {
    give: Object.assign(give, give),
    index: Object.assign(index, index),
}

export default findings