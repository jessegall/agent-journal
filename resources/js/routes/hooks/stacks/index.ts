import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Hooks\StackInspectionController::__invoke
* @see app/Http/Controllers/Hooks/StackInspectionController.php:18
* @route '/hooks/stacks/{agentId}/{sessionId}'
*/
export const show = (args: { agentId: string | number, sessionId: string | number } | [agentId: string | number, sessionId: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/hooks/stacks/{agentId}/{sessionId}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hooks\StackInspectionController::__invoke
* @see app/Http/Controllers/Hooks/StackInspectionController.php:18
* @route '/hooks/stacks/{agentId}/{sessionId}'
*/
show.url = (args: { agentId: string | number, sessionId: string | number } | [agentId: string | number, sessionId: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            agentId: args[0],
            sessionId: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        agentId: args.agentId,
        sessionId: args.sessionId,
    }

    return show.definition.url
            .replace('{agentId}', parsedArgs.agentId.toString())
            .replace('{sessionId}', parsedArgs.sessionId.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\StackInspectionController::__invoke
* @see app/Http/Controllers/Hooks/StackInspectionController.php:18
* @route '/hooks/stacks/{agentId}/{sessionId}'
*/
show.get = (args: { agentId: string | number, sessionId: string | number } | [agentId: string | number, sessionId: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hooks\StackInspectionController::__invoke
* @see app/Http/Controllers/Hooks/StackInspectionController.php:18
* @route '/hooks/stacks/{agentId}/{sessionId}'
*/
show.head = (args: { agentId: string | number, sessionId: string | number } | [agentId: string | number, sessionId: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hooks\StackInspectionController::__invoke
* @see app/Http/Controllers/Hooks/StackInspectionController.php:18
* @route '/hooks/stacks/{agentId}/{sessionId}'
*/
const showForm = (args: { agentId: string | number, sessionId: string | number } | [agentId: string | number, sessionId: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hooks\StackInspectionController::__invoke
* @see app/Http/Controllers/Hooks/StackInspectionController.php:18
* @route '/hooks/stacks/{agentId}/{sessionId}'
*/
showForm.get = (args: { agentId: string | number, sessionId: string | number } | [agentId: string | number, sessionId: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hooks\StackInspectionController::__invoke
* @see app/Http/Controllers/Hooks/StackInspectionController.php:18
* @route '/hooks/stacks/{agentId}/{sessionId}'
*/
showForm.head = (args: { agentId: string | number, sessionId: string | number } | [agentId: string | number, sessionId: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

const stacks = {
    show: Object.assign(show, show),
}

export default stacks