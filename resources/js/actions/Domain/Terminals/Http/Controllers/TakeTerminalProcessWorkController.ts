import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\TakeTerminalProcessWorkController::__invoke
* @route '/hooks/journal/processes'
*/
const TakeTerminalProcessWorkController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeTerminalProcessWorkController.url(options),
    method: 'post',
})

TakeTerminalProcessWorkController.definition = {
    methods: ["post"],
    url: '/hooks/journal/processes',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\TakeTerminalProcessWorkController::__invoke
* @route '/hooks/journal/processes'
*/
TakeTerminalProcessWorkController.url = (options?: RouteQueryOptions) => {
    return TakeTerminalProcessWorkController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\TakeTerminalProcessWorkController::__invoke
* @route '/hooks/journal/processes'
*/
TakeTerminalProcessWorkController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeTerminalProcessWorkController.url(options),
    method: 'post',
})

/**
* @see \Domain\Terminals\Http\Controllers\TakeTerminalProcessWorkController::legacy
* @route '/hooks/journal/terminal-processes'
*/
export const legacy = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: legacy.url(options),
    method: 'post',
})

legacy.definition = {
    methods: ["post"],
    url: '/hooks/journal/terminal-processes',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\TakeTerminalProcessWorkController::legacy
* @route '/hooks/journal/terminal-processes'
*/
legacy.url = (options?: RouteQueryOptions) => {
    return legacy.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\TakeTerminalProcessWorkController::legacy
* @route '/hooks/journal/terminal-processes'
*/
legacy.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: legacy.url(options),
    method: 'post',
})

TakeTerminalProcessWorkController.legacy = legacy

export default TakeTerminalProcessWorkController