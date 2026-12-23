import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Automation\Http\Controllers\ShowAutomationHistoryController::__invoke
* @route '/automations/{automation}/history'
*/
const ShowAutomationHistoryController = (args: { automation: string | { id: string } } | [automation: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAutomationHistoryController.url(args, options),
    method: 'get',
})

ShowAutomationHistoryController.definition = {
    methods: ["get","head"],
    url: '/automations/{automation}/history',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Automation\Http\Controllers\ShowAutomationHistoryController::__invoke
* @route '/automations/{automation}/history'
*/
ShowAutomationHistoryController.url = (args: { automation: string | { id: string } } | [automation: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { automation: args }
    }

    if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
        args = { automation: args.id }
    }

    if (Array.isArray(args)) {
        args = {
            automation: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        automation: typeof args.automation === 'object'
        ? args.automation.id
        : args.automation,
    }

    return ShowAutomationHistoryController.definition.url
            .replace('{automation}', parsedArgs.automation.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Automation\Http\Controllers\ShowAutomationHistoryController::__invoke
* @route '/automations/{automation}/history'
*/
ShowAutomationHistoryController.get = (args: { automation: string | { id: string } } | [automation: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowAutomationHistoryController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Automation\Http\Controllers\ShowAutomationHistoryController::__invoke
* @route '/automations/{automation}/history'
*/
ShowAutomationHistoryController.head = (args: { automation: string | { id: string } } | [automation: string | { id: string } ] | string | { id: string }, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowAutomationHistoryController.url(args, options),
    method: 'head',
})

export default ShowAutomationHistoryController