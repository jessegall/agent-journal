import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ShowMachineLineController::__invoke
* @route '/connect/{code}'
*/
const ShowMachineLineController = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowMachineLineController.url(args, options),
    method: 'get',
})

ShowMachineLineController.definition = {
    methods: ["get","head"],
    url: '/connect/{code}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowMachineLineController::__invoke
* @route '/connect/{code}'
*/
ShowMachineLineController.url = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ShowMachineLineController.definition.url
            .replace('{code}', parsedArgs.code.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowMachineLineController::__invoke
* @route '/connect/{code}'
*/
ShowMachineLineController.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowMachineLineController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowMachineLineController::__invoke
* @route '/connect/{code}'
*/
ShowMachineLineController.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowMachineLineController.url(args, options),
    method: 'head',
})

export default ShowMachineLineController