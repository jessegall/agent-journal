import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plans\Http\Controllers\PlansController::index
* @see domain/Plans/src/Http/Controllers/PlansController.php:20
* @route '/plans'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/plans',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Controllers\PlansController::index
* @see domain/Plans/src/Http/Controllers/PlansController.php:20
* @route '/plans'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\PlansController::index
* @see domain/Plans/src/Http/Controllers/PlansController.php:20
* @route '/plans'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::index
* @see domain/Plans/src/Http/Controllers/PlansController.php:20
* @route '/plans'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::index
* @see domain/Plans/src/Http/Controllers/PlansController.php:20
* @route '/plans'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::index
* @see domain/Plans/src/Http/Controllers/PlansController.php:20
* @route '/plans'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::index
* @see domain/Plans/src/Http/Controllers/PlansController.php:20
* @route '/plans'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \Domain\Plans\Http\Controllers\PlansController::planTask
* @see domain/Plans/src/Http/Controllers/PlansController.php:35
* @route '/plans/{plan}/tasks/{task}'
*/
export const planTask = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: planTask.url(args, options),
    method: 'get',
})

planTask.definition = {
    methods: ["get","head"],
    url: '/plans/{plan}/tasks/{task}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Controllers\PlansController::planTask
* @see domain/Plans/src/Http/Controllers/PlansController.php:35
* @route '/plans/{plan}/tasks/{task}'
*/
planTask.url = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            plan: args[0],
            task: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        plan: args.plan,
        task: args.task,
    }

    return planTask.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\PlansController::planTask
* @see domain/Plans/src/Http/Controllers/PlansController.php:35
* @route '/plans/{plan}/tasks/{task}'
*/
planTask.get = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: planTask.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::planTask
* @see domain/Plans/src/Http/Controllers/PlansController.php:35
* @route '/plans/{plan}/tasks/{task}'
*/
planTask.head = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: planTask.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::planTask
* @see domain/Plans/src/Http/Controllers/PlansController.php:35
* @route '/plans/{plan}/tasks/{task}'
*/
const planTaskForm = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: planTask.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::planTask
* @see domain/Plans/src/Http/Controllers/PlansController.php:35
* @route '/plans/{plan}/tasks/{task}'
*/
planTaskForm.get = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: planTask.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::planTask
* @see domain/Plans/src/Http/Controllers/PlansController.php:35
* @route '/plans/{plan}/tasks/{task}'
*/
planTaskForm.head = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: planTask.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

planTask.form = planTaskForm

/**
* @see \Domain\Plans\Http\Controllers\PlansController::plan
* @see domain/Plans/src/Http/Controllers/PlansController.php:25
* @route '/plans/{plan}'
*/
export const plan = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: plan.url(args, options),
    method: 'get',
})

plan.definition = {
    methods: ["get","head"],
    url: '/plans/{plan}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Controllers\PlansController::plan
* @see domain/Plans/src/Http/Controllers/PlansController.php:25
* @route '/plans/{plan}'
*/
plan.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { plan: args }
    }

    if (Array.isArray(args)) {
        args = {
            plan: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        plan: args.plan,
    }

    return plan.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\PlansController::plan
* @see domain/Plans/src/Http/Controllers/PlansController.php:25
* @route '/plans/{plan}'
*/
plan.get = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: plan.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::plan
* @see domain/Plans/src/Http/Controllers/PlansController.php:25
* @route '/plans/{plan}'
*/
plan.head = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: plan.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::plan
* @see domain/Plans/src/Http/Controllers/PlansController.php:25
* @route '/plans/{plan}'
*/
const planForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: plan.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::plan
* @see domain/Plans/src/Http/Controllers/PlansController.php:25
* @route '/plans/{plan}'
*/
planForm.get = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: plan.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::plan
* @see domain/Plans/src/Http/Controllers/PlansController.php:25
* @route '/plans/{plan}'
*/
planForm.head = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: plan.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

plan.form = planForm

/**
* @see \Domain\Plans\Http\Controllers\PlansController::phase
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/phases/{phase}'
*/
export const phase = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: phase.url(args, options),
    method: 'get',
})

phase.definition = {
    methods: ["get","head"],
    url: '/plans/{plan}/phases/{phase}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Controllers\PlansController::phase
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/phases/{phase}'
*/
phase.url = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            plan: args[0],
            phase: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        plan: args.plan,
        phase: args.phase,
    }

    return phase.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace('{phase}', parsedArgs.phase.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\PlansController::phase
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/phases/{phase}'
*/
phase.get = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: phase.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::phase
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/phases/{phase}'
*/
phase.head = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: phase.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::phase
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/phases/{phase}'
*/
const phaseForm = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: phase.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::phase
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/phases/{phase}'
*/
phaseForm.get = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: phase.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::phase
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/phases/{phase}'
*/
phaseForm.head = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: phase.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

phase.form = phaseForm

const PlansController = { index, planTask, plan, phase }

export default PlansController