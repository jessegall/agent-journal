import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\SweepTerminalCommandsController::__invoke
* @route '/hooks/journal/terminal-commands'
*/
const SweepTerminalCommandsController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SweepTerminalCommandsController.url(options),
    method: 'post',
})

SweepTerminalCommandsController.definition = {
    methods: ["post"],
    url: '/hooks/journal/terminal-commands',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\SweepTerminalCommandsController::__invoke
* @route '/hooks/journal/terminal-commands'
*/
SweepTerminalCommandsController.url = (options?: RouteQueryOptions) => {
    return SweepTerminalCommandsController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\SweepTerminalCommandsController::__invoke
* @route '/hooks/journal/terminal-commands'
*/
SweepTerminalCommandsController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SweepTerminalCommandsController.url(options),
    method: 'post',
})

export default SweepTerminalCommandsController