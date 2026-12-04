import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans'
*/
export const list = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: list.url(options),
    method: 'get',
})

list.definition = {
    methods: ["get","head"],
    url: '/plans',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans'
*/
list.url = (options?: RouteQueryOptions) => {
    return list.definition.url + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans'
*/
list.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: list.url(options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans'
*/
list.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: list.url(options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans'
*/
const listForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url(options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans'
*/
listForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url(options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans'
*/
listForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

list.form = listForm

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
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
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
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
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/tasks/{task}'
*/
planTask.get = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: planTask.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/tasks/{task}'
*/
planTask.head = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: planTask.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/tasks/{task}'
*/
const planTaskForm = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: planTask.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/tasks/{task}'
*/
planTaskForm.get = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: planTask.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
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
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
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
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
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
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}'
*/
plan.get = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: plan.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}'
*/
plan.head = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: plan.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}'
*/
const planForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: plan.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}'
*/
planForm.get = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: plan.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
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
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph'
*/
export const planGraph = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: planGraph.url(args, options),
    method: 'get',
})

planGraph.definition = {
    methods: ["get","head"],
    url: '/plans/{plan}/graph',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph'
*/
planGraph.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return planGraph.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph'
*/
planGraph.get = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: planGraph.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph'
*/
planGraph.head = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: planGraph.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph'
*/
const planGraphForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: planGraph.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph'
*/
planGraphForm.get = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: planGraph.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph'
*/
planGraphForm.head = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: planGraph.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

planGraph.form = planGraphForm

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph/{node}'
*/
export const planGraphNode = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: planGraphNode.url(args, options),
    method: 'get',
})

planGraphNode.definition = {
    methods: ["get","head"],
    url: '/plans/{plan}/graph/{node}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph/{node}'
*/
planGraphNode.url = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            plan: args[0],
            node: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        plan: args.plan,
        node: args.node,
    }

    return planGraphNode.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace('{node}', parsedArgs.node.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph/{node}'
*/
planGraphNode.get = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: planGraphNode.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph/{node}'
*/
planGraphNode.head = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: planGraphNode.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph/{node}'
*/
const planGraphNodeForm = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: planGraphNode.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph/{node}'
*/
planGraphNodeForm.get = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: planGraphNode.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph/{node}'
*/
planGraphNodeForm.head = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: planGraphNode.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

planGraphNode.form = planGraphNodeForm

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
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
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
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
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/phases/{phase}'
*/
phase.get = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: phase.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/phases/{phase}'
*/
phase.head = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: phase.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/phases/{phase}'
*/
const phaseForm = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: phase.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/phases/{phase}'
*/
phaseForm.get = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: phase.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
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

/**
* @see \Domain\Plans\Http\Controllers\StartPlanController::__invoke
* @see domain/Plans/src/Http/Controllers/StartPlanController.php:22
* @route '/plans/{plan}/start'
*/
export const start = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: start.url(args, options),
    method: 'post',
})

start.definition = {
    methods: ["post"],
    url: '/plans/{plan}/start',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\StartPlanController::__invoke
* @see domain/Plans/src/Http/Controllers/StartPlanController.php:22
* @route '/plans/{plan}/start'
*/
start.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return start.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\StartPlanController::__invoke
* @see domain/Plans/src/Http/Controllers/StartPlanController.php:22
* @route '/plans/{plan}/start'
*/
start.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: start.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\StartPlanController::__invoke
* @see domain/Plans/src/Http/Controllers/StartPlanController.php:22
* @route '/plans/{plan}/start'
*/
const startForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: start.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\StartPlanController::__invoke
* @see domain/Plans/src/Http/Controllers/StartPlanController.php:22
* @route '/plans/{plan}/start'
*/
startForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: start.url(args, options),
    method: 'post',
})

start.form = startForm

/**
* @see \Domain\Plans\Http\Controllers\CreatePlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CreatePlanPageController.php:22
* @route '/plans/create'
*/
export const createPlan = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: createPlan.url(options),
    method: 'post',
})

createPlan.definition = {
    methods: ["post"],
    url: '/plans/create',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\CreatePlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CreatePlanPageController.php:22
* @route '/plans/create'
*/
createPlan.url = (options?: RouteQueryOptions) => {
    return createPlan.definition.url + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\CreatePlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CreatePlanPageController.php:22
* @route '/plans/create'
*/
createPlan.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: createPlan.url(options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\CreatePlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CreatePlanPageController.php:22
* @route '/plans/create'
*/
const createPlanForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: createPlan.url(options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\CreatePlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CreatePlanPageController.php:22
* @route '/plans/create'
*/
createPlanForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: createPlan.url(options),
    method: 'post',
})

createPlan.form = createPlanForm

/**
* @see \Domain\Plans\Http\Controllers\CancelPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanPageController.php:17
* @route '/plans/{plan}/cancel'
*/
export const cancelPlan = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancelPlan.url(args, options),
    method: 'post',
})

cancelPlan.definition = {
    methods: ["post"],
    url: '/plans/{plan}/cancel',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\CancelPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanPageController.php:17
* @route '/plans/{plan}/cancel'
*/
cancelPlan.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return cancelPlan.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\CancelPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanPageController.php:17
* @route '/plans/{plan}/cancel'
*/
cancelPlan.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancelPlan.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\CancelPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanPageController.php:17
* @route '/plans/{plan}/cancel'
*/
const cancelPlanForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelPlan.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\CancelPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanPageController.php:17
* @route '/plans/{plan}/cancel'
*/
cancelPlanForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelPlan.url(args, options),
    method: 'post',
})

cancelPlan.form = cancelPlanForm

/**
* @see \Domain\Plans\Http\Controllers\SuggestPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/SuggestPlanGraphPageController.php:14
* @route '/plans/{plan}/graph/suggest'
*/
export const suggestWaits = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: suggestWaits.url(args, options),
    method: 'post',
})

suggestWaits.definition = {
    methods: ["post"],
    url: '/plans/{plan}/graph/suggest',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\SuggestPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/SuggestPlanGraphPageController.php:14
* @route '/plans/{plan}/graph/suggest'
*/
suggestWaits.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return suggestWaits.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\SuggestPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/SuggestPlanGraphPageController.php:14
* @route '/plans/{plan}/graph/suggest'
*/
suggestWaits.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: suggestWaits.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\SuggestPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/SuggestPlanGraphPageController.php:14
* @route '/plans/{plan}/graph/suggest'
*/
const suggestWaitsForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: suggestWaits.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\SuggestPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/SuggestPlanGraphPageController.php:14
* @route '/plans/{plan}/graph/suggest'
*/
suggestWaitsForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: suggestWaits.url(args, options),
    method: 'post',
})

suggestWaits.form = suggestWaitsForm

/**
* @see \Domain\Plans\Http\Controllers\ApplyPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApplyPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/apply'
*/
export const applyWaits = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: applyWaits.url(args, options),
    method: 'post',
})

applyWaits.definition = {
    methods: ["post"],
    url: '/plans/{plan}/graph/apply',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\ApplyPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApplyPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/apply'
*/
applyWaits.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return applyWaits.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\ApplyPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApplyPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/apply'
*/
applyWaits.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: applyWaits.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\ApplyPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApplyPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/apply'
*/
const applyWaitsForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: applyWaits.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\ApplyPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApplyPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/apply'
*/
applyWaitsForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: applyWaits.url(args, options),
    method: 'post',
})

applyWaits.form = applyWaitsForm

/**
* @see \Domain\Plans\Http\Controllers\UndoPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/UndoPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/undo'
*/
export const undoWaits = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: undoWaits.url(args, options),
    method: 'post',
})

undoWaits.definition = {
    methods: ["post"],
    url: '/plans/{plan}/graph/undo',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\UndoPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/UndoPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/undo'
*/
undoWaits.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return undoWaits.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\UndoPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/UndoPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/undo'
*/
undoWaits.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: undoWaits.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\UndoPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/UndoPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/undo'
*/
const undoWaitsForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: undoWaits.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\UndoPlanGraphPageController::__invoke
* @see domain/Plans/src/Http/Controllers/UndoPlanGraphPageController.php:17
* @route '/plans/{plan}/graph/undo'
*/
undoWaitsForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: undoWaits.url(args, options),
    method: 'post',
})

undoWaits.form = undoWaitsForm

/**
* @see \Domain\Plans\Http\Controllers\AssignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/AssignPlanWorkPageController.php:17
* @route '/plans/{plan}/work'
*/
export const assignWork = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: assignWork.url(args, options),
    method: 'post',
})

assignWork.definition = {
    methods: ["post"],
    url: '/plans/{plan}/work',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\AssignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/AssignPlanWorkPageController.php:17
* @route '/plans/{plan}/work'
*/
assignWork.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return assignWork.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\AssignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/AssignPlanWorkPageController.php:17
* @route '/plans/{plan}/work'
*/
assignWork.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: assignWork.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\AssignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/AssignPlanWorkPageController.php:17
* @route '/plans/{plan}/work'
*/
const assignWorkForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: assignWork.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\AssignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/AssignPlanWorkPageController.php:17
* @route '/plans/{plan}/work'
*/
assignWorkForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: assignWork.url(args, options),
    method: 'post',
})

assignWork.form = assignWorkForm

/**
* @see \Domain\Plans\Http\Controllers\ReassignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ReassignPlanWorkPageController.php:17
* @route '/plans/{plan}/work/reassign'
*/
export const reassignWork = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reassignWork.url(args, options),
    method: 'post',
})

reassignWork.definition = {
    methods: ["post"],
    url: '/plans/{plan}/work/reassign',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\ReassignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ReassignPlanWorkPageController.php:17
* @route '/plans/{plan}/work/reassign'
*/
reassignWork.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return reassignWork.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\ReassignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ReassignPlanWorkPageController.php:17
* @route '/plans/{plan}/work/reassign'
*/
reassignWork.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reassignWork.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\ReassignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ReassignPlanWorkPageController.php:17
* @route '/plans/{plan}/work/reassign'
*/
const reassignWorkForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reassignWork.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\ReassignPlanWorkPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ReassignPlanWorkPageController.php:17
* @route '/plans/{plan}/work/reassign'
*/
reassignWorkForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reassignWork.url(args, options),
    method: 'post',
})

reassignWork.form = reassignWorkForm

/**
* @see \Domain\Plans\Http\Controllers\FinishPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/FinishPlanPageController.php:17
* @route '/plans/{plan}/finish'
*/
export const finishPlan = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: finishPlan.url(args, options),
    method: 'post',
})

finishPlan.definition = {
    methods: ["post"],
    url: '/plans/{plan}/finish',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\FinishPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/FinishPlanPageController.php:17
* @route '/plans/{plan}/finish'
*/
finishPlan.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return finishPlan.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\FinishPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/FinishPlanPageController.php:17
* @route '/plans/{plan}/finish'
*/
finishPlan.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: finishPlan.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\FinishPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/FinishPlanPageController.php:17
* @route '/plans/{plan}/finish'
*/
const finishPlanForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: finishPlan.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\FinishPlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/FinishPlanPageController.php:17
* @route '/plans/{plan}/finish'
*/
finishPlanForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: finishPlan.url(args, options),
    method: 'post',
})

finishPlan.form = finishPlanForm

/**
* @see \Domain\Plans\Http\Controllers\RequestPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanReviewPageController.php:21
* @route '/plans/{plan}/review'
*/
export const requestReview = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestReview.url(args, options),
    method: 'post',
})

requestReview.definition = {
    methods: ["post"],
    url: '/plans/{plan}/review',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\RequestPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanReviewPageController.php:21
* @route '/plans/{plan}/review'
*/
requestReview.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return requestReview.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\RequestPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanReviewPageController.php:21
* @route '/plans/{plan}/review'
*/
requestReview.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestReview.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\RequestPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanReviewPageController.php:21
* @route '/plans/{plan}/review'
*/
const requestReviewForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestReview.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\RequestPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanReviewPageController.php:21
* @route '/plans/{plan}/review'
*/
requestReviewForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestReview.url(args, options),
    method: 'post',
})

requestReview.form = requestReviewForm

/**
* @see \Domain\Plans\Http\Controllers\CancelPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanReviewPageController.php:17
* @route '/plans/{plan}/review/withdraw'
*/
export const cancelReview = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancelReview.url(args, options),
    method: 'post',
})

cancelReview.definition = {
    methods: ["post"],
    url: '/plans/{plan}/review/withdraw',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\CancelPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanReviewPageController.php:17
* @route '/plans/{plan}/review/withdraw'
*/
cancelReview.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return cancelReview.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\CancelPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanReviewPageController.php:17
* @route '/plans/{plan}/review/withdraw'
*/
cancelReview.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancelReview.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\CancelPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanReviewPageController.php:17
* @route '/plans/{plan}/review/withdraw'
*/
const cancelReviewForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelReview.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\CancelPlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CancelPlanReviewPageController.php:17
* @route '/plans/{plan}/review/withdraw'
*/
cancelReviewForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelReview.url(args, options),
    method: 'post',
})

cancelReview.form = cancelReviewForm

/**
* @see \Domain\Plans\Http\Controllers\ApprovePlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApprovePlanReviewPageController.php:17
* @route '/plans/{plan}/review/approve'
*/
export const approveReview = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approveReview.url(args, options),
    method: 'post',
})

approveReview.definition = {
    methods: ["post"],
    url: '/plans/{plan}/review/approve',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\ApprovePlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApprovePlanReviewPageController.php:17
* @route '/plans/{plan}/review/approve'
*/
approveReview.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return approveReview.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\ApprovePlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApprovePlanReviewPageController.php:17
* @route '/plans/{plan}/review/approve'
*/
approveReview.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approveReview.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\ApprovePlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApprovePlanReviewPageController.php:17
* @route '/plans/{plan}/review/approve'
*/
const approveReviewForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approveReview.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\ApprovePlanReviewPageController::__invoke
* @see domain/Plans/src/Http/Controllers/ApprovePlanReviewPageController.php:17
* @route '/plans/{plan}/review/approve'
*/
approveReviewForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approveReview.url(args, options),
    method: 'post',
})

approveReview.form = approveReviewForm

/**
* @see \Domain\Plans\Http\Controllers\RequestPlanChangesPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanChangesPageController.php:17
* @route '/plans/{plan}/review/changes'
*/
export const requestChanges = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestChanges.url(args, options),
    method: 'post',
})

requestChanges.definition = {
    methods: ["post"],
    url: '/plans/{plan}/review/changes',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\RequestPlanChangesPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanChangesPageController.php:17
* @route '/plans/{plan}/review/changes'
*/
requestChanges.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return requestChanges.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\RequestPlanChangesPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanChangesPageController.php:17
* @route '/plans/{plan}/review/changes'
*/
requestChanges.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: requestChanges.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\RequestPlanChangesPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanChangesPageController.php:17
* @route '/plans/{plan}/review/changes'
*/
const requestChangesForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestChanges.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\RequestPlanChangesPageController::__invoke
* @see domain/Plans/src/Http/Controllers/RequestPlanChangesPageController.php:17
* @route '/plans/{plan}/review/changes'
*/
requestChangesForm.post = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: requestChanges.url(args, options),
    method: 'post',
})

requestChanges.form = requestChangesForm

const plans = {
    list: Object.assign(list, list),
    planTask: Object.assign(planTask, planTask),
    plan: Object.assign(plan, plan),
    planGraph: Object.assign(planGraph, planGraph),
    planGraphNode: Object.assign(planGraphNode, planGraphNode),
    phase: Object.assign(phase, phase),
    start: Object.assign(start, start),
    createPlan: Object.assign(createPlan, createPlan),
    cancelPlan: Object.assign(cancelPlan, cancelPlan),
    suggestWaits: Object.assign(suggestWaits, suggestWaits),
    applyWaits: Object.assign(applyWaits, applyWaits),
    undoWaits: Object.assign(undoWaits, undoWaits),
    assignWork: Object.assign(assignWork, assignWork),
    reassignWork: Object.assign(reassignWork, reassignWork),
    finishPlan: Object.assign(finishPlan, finishPlan),
    requestReview: Object.assign(requestReview, requestReview),
    cancelReview: Object.assign(cancelReview, cancelReview),
    approveReview: Object.assign(approveReview, approveReview),
    requestChanges: Object.assign(requestChanges, requestChanges),
}

export default plans