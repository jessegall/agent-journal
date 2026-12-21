import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\WakeTerminalDriverController::__invoke
* @route '/hooks/journal/wake'
*/
const WakeTerminalDriverController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: WakeTerminalDriverController.url(options),
    method: 'post',
})

WakeTerminalDriverController.definition = {
    methods: ["post"],
    url: '/hooks/journal/wake',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\WakeTerminalDriverController::__invoke
* @route '/hooks/journal/wake'
*/
WakeTerminalDriverController.url = (options?: RouteQueryOptions) => {
    return WakeTerminalDriverController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\WakeTerminalDriverController::__invoke
* @route '/hooks/journal/wake'
*/
WakeTerminalDriverController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: WakeTerminalDriverController.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\WakeTerminalDriverController::once
* @route '/hooks/journal/terminal-wake'
*/
export const once = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: once.url(options),
    method: 'post',
})

once.definition = {
    methods: ["post"],
    url: '/hooks/journal/terminal-wake',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\WakeTerminalDriverController::once
* @route '/hooks/journal/terminal-wake'
*/
once.url = (options?: RouteQueryOptions) => {
    return once.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\WakeTerminalDriverController::once
* @route '/hooks/journal/terminal-wake'
*/
once.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: once.url(options),
    method: 'post',
})

WakeTerminalDriverController.once = once

export default WakeTerminalDriverController