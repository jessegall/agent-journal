import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\OpenSetupController::__invoke
* @route '/setup/open/{code}'
*/
const OpenSetupController = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenSetupController.url(args, options),
    method: 'get',
})

OpenSetupController.definition = {
    methods: ["get","head"],
    url: '/setup/open/{code}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Setup\OpenSetupController::__invoke
* @route '/setup/open/{code}'
*/
OpenSetupController.url = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return OpenSetupController.definition.url
            .replace('{code}', parsedArgs.code.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\OpenSetupController::__invoke
* @route '/setup/open/{code}'
*/
OpenSetupController.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: OpenSetupController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setup\OpenSetupController::__invoke
* @route '/setup/open/{code}'
*/
OpenSetupController.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: OpenSetupController.url(args, options),
    method: 'head',
})

export default OpenSetupController