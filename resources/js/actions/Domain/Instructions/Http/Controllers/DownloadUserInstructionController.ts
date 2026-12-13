import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Instructions\Http\Controllers\DownloadUserInstructionController::__invoke
* @route '/instructions/{instruction}/download'
*/
const DownloadUserInstructionController = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: DownloadUserInstructionController.url(args, options),
    method: 'get',
})

DownloadUserInstructionController.definition = {
    methods: ["get","head"],
    url: '/instructions/{instruction}/download',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Instructions\Http\Controllers\DownloadUserInstructionController::__invoke
* @route '/instructions/{instruction}/download'
*/
DownloadUserInstructionController.url = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { instruction: args }
    }

    if (Array.isArray(args)) {
        args = {
            instruction: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        instruction: args.instruction,
    }

    return DownloadUserInstructionController.definition.url
            .replace('{instruction}', parsedArgs.instruction.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Instructions\Http\Controllers\DownloadUserInstructionController::__invoke
* @route '/instructions/{instruction}/download'
*/
DownloadUserInstructionController.get = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: DownloadUserInstructionController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Instructions\Http\Controllers\DownloadUserInstructionController::__invoke
* @route '/instructions/{instruction}/download'
*/
DownloadUserInstructionController.head = (args: { instruction: string | number } | [instruction: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: DownloadUserInstructionController.url(args, options),
    method: 'head',
})

export default DownloadUserInstructionController