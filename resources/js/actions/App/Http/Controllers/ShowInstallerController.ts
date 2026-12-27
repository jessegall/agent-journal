import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\ShowInstallerController::__invoke
* @route '/install/{code}'
*/
const ShowInstallerController = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowInstallerController.url(args, options),
    method: 'get',
})

ShowInstallerController.definition = {
    methods: ["get","head"],
    url: '/install/{code}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\ShowInstallerController::__invoke
* @route '/install/{code}'
*/
ShowInstallerController.url = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { code: args }
    }

    if (Array.isArray(args)) {
        args = {
            code: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        code: args.code,
    }

    return ShowInstallerController.definition.url
            .replace('{code}', parsedArgs.code.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\ShowInstallerController::__invoke
* @route '/install/{code}'
*/
ShowInstallerController.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowInstallerController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ShowInstallerController::__invoke
* @route '/install/{code}'
*/
ShowInstallerController.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowInstallerController.url(args, options),
    method: 'head',
})

export default ShowInstallerController