import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ShowFilesProgramController::__invoke
* @route '/terminal/files-program/{system}'
*/
const ShowFilesProgramController = (args: { system: string | number } | [system: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowFilesProgramController.url(args, options),
    method: 'get',
})

ShowFilesProgramController.definition = {
    methods: ["get","head"],
    url: '/terminal/files-program/{system}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Terminals\Http\Controllers\ShowFilesProgramController::__invoke
* @route '/terminal/files-program/{system}'
*/
ShowFilesProgramController.url = (args: { system: string | number } | [system: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { system: args }
    }

    if (Array.isArray(args)) {
        args = {
            system: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        system: args.system,
    }

    return ShowFilesProgramController.definition.url
            .replace('{system}', parsedArgs.system.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ShowFilesProgramController::__invoke
* @route '/terminal/files-program/{system}'
*/
ShowFilesProgramController.get = (args: { system: string | number } | [system: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowFilesProgramController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Terminals\Http\Controllers\ShowFilesProgramController::__invoke
* @route '/terminal/files-program/{system}'
*/
ShowFilesProgramController.head = (args: { system: string | number } | [system: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowFilesProgramController.url(args, options),
    method: 'head',
})

export default ShowFilesProgramController