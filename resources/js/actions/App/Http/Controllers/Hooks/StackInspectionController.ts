import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hooks\StackInspectionController::__invoke
* @see app/Http/Controllers/Hooks/StackInspectionController.php:18
* @route '/hooks/stacks/{agentId}/{sessionId}'
*/
const StackInspectionController = (args: { agentId: string | number, sessionId: string | number } | [agentId: string | number, sessionId: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: StackInspectionController.url(args, options),
    method: 'get',
})

StackInspectionController.definition = {
    methods: ["get","head"],
    url: '/hooks/stacks/{agentId}/{sessionId}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Hooks\StackInspectionController::__invoke
* @see app/Http/Controllers/Hooks/StackInspectionController.php:18
* @route '/hooks/stacks/{agentId}/{sessionId}'
*/
StackInspectionController.url = (args: { agentId: string | number, sessionId: string | number } | [agentId: string | number, sessionId: string | number ], options?: RouteQueryOptions) => {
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

    return StackInspectionController.definition.url
            .replace('{agentId}', parsedArgs.agentId.toString())
            .replace('{sessionId}', parsedArgs.sessionId.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\StackInspectionController::__invoke
* @see app/Http/Controllers/Hooks/StackInspectionController.php:18
* @route '/hooks/stacks/{agentId}/{sessionId}'
*/
StackInspectionController.get = (args: { agentId: string | number, sessionId: string | number } | [agentId: string | number, sessionId: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: StackInspectionController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hooks\StackInspectionController::__invoke
* @see app/Http/Controllers/Hooks/StackInspectionController.php:18
* @route '/hooks/stacks/{agentId}/{sessionId}'
*/
StackInspectionController.head = (args: { agentId: string | number, sessionId: string | number } | [agentId: string | number, sessionId: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: StackInspectionController.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Hooks\StackInspectionController::__invoke
* @see app/Http/Controllers/Hooks/StackInspectionController.php:18
* @route '/hooks/stacks/{agentId}/{sessionId}'
*/
const StackInspectionControllerForm = (args: { agentId: string | number, sessionId: string | number } | [agentId: string | number, sessionId: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: StackInspectionController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hooks\StackInspectionController::__invoke
* @see app/Http/Controllers/Hooks/StackInspectionController.php:18
* @route '/hooks/stacks/{agentId}/{sessionId}'
*/
StackInspectionControllerForm.get = (args: { agentId: string | number, sessionId: string | number } | [agentId: string | number, sessionId: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: StackInspectionController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Hooks\StackInspectionController::__invoke
* @see app/Http/Controllers/Hooks/StackInspectionController.php:18
* @route '/hooks/stacks/{agentId}/{sessionId}'
*/
StackInspectionControllerForm.head = (args: { agentId: string | number, sessionId: string | number } | [agentId: string | number, sessionId: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: StackInspectionController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

StackInspectionController.form = StackInspectionControllerForm

export default StackInspectionController