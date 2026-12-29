import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Machines\Http\Controllers\ShowMachineProgramController::__invoke
* @route '/install/m/{number}/{system}'
*/
const ShowMachineProgramController = (args: { number: string | number, system: string | number } | [number: string | number, system: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowMachineProgramController.url(args, options),
    method: 'get',
})

ShowMachineProgramController.definition = {
    methods: ["get","head"],
    url: '/install/m/{number}/{system}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Machines\Http\Controllers\ShowMachineProgramController::__invoke
* @route '/install/m/{number}/{system}'
*/
ShowMachineProgramController.url = (args: { number: string | number, system: string | number } | [number: string | number, system: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            number: args[0],
            system: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        number: args.number,
        system: args.system,
    }

    return ShowMachineProgramController.definition.url
            .replace('{number}', parsedArgs.number.toString())
            .replace('{system}', parsedArgs.system.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Machines\Http\Controllers\ShowMachineProgramController::__invoke
* @route '/install/m/{number}/{system}'
*/
ShowMachineProgramController.get = (args: { number: string | number, system: string | number } | [number: string | number, system: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowMachineProgramController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Machines\Http\Controllers\ShowMachineProgramController::__invoke
* @route '/install/m/{number}/{system}'
*/
ShowMachineProgramController.head = (args: { number: string | number, system: string | number } | [number: string | number, system: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowMachineProgramController.url(args, options),
    method: 'head',
})

export default ShowMachineProgramController