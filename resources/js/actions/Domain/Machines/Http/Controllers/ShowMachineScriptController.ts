import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Machines\Http\Controllers\ShowMachineScriptController::__invoke
* @route '/install/m/{number}'
*/
const ShowMachineScriptController = (args: { number: string | number } | [number: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowMachineScriptController.url(args, options),
    method: 'get',
})

ShowMachineScriptController.definition = {
    methods: ["get","head"],
    url: '/install/m/{number}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Machines\Http\Controllers\ShowMachineScriptController::__invoke
* @route '/install/m/{number}'
*/
ShowMachineScriptController.url = (args: { number: string | number } | [number: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { number: args }
    }

    if (Array.isArray(args)) {
        args = {
            number: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        number: args.number,
    }

    return ShowMachineScriptController.definition.url
            .replace('{number}', parsedArgs.number.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Machines\Http\Controllers\ShowMachineScriptController::__invoke
* @route '/install/m/{number}'
*/
ShowMachineScriptController.get = (args: { number: string | number } | [number: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowMachineScriptController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Machines\Http\Controllers\ShowMachineScriptController::__invoke
* @route '/install/m/{number}'
*/
ShowMachineScriptController.head = (args: { number: string | number } | [number: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowMachineScriptController.url(args, options),
    method: 'head',
})

export default ShowMachineScriptController