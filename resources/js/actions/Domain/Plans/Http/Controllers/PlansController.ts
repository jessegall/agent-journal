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
* @see \Domain\Plans\Http\Controllers\PlansController::task
* @see domain/Plans/src/Http/Controllers/PlansController.php:40
* @route '/plans/{plan}/tasks/{task}'
*/
export const task = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: task.url(args, options),
    method: 'get',
})

task.definition = {
    methods: ["get","head"],
    url: '/plans/{plan}/tasks/{task}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Controllers\PlansController::task
* @see domain/Plans/src/Http/Controllers/PlansController.php:40
* @route '/plans/{plan}/tasks/{task}'
*/
task.url = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions) => {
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

    return task.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\PlansController::task
* @see domain/Plans/src/Http/Controllers/PlansController.php:40
* @route '/plans/{plan}/tasks/{task}'
*/
task.get = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: task.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::task
* @see domain/Plans/src/Http/Controllers/PlansController.php:40
* @route '/plans/{plan}/tasks/{task}'
*/
task.head = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: task.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::task
* @see domain/Plans/src/Http/Controllers/PlansController.php:40
* @route '/plans/{plan}/tasks/{task}'
*/
const taskForm = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: task.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::task
* @see domain/Plans/src/Http/Controllers/PlansController.php:40
* @route '/plans/{plan}/tasks/{task}'
*/
taskForm.get = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: task.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::task
* @see domain/Plans/src/Http/Controllers/PlansController.php:40
* @route '/plans/{plan}/tasks/{task}'
*/
taskForm.head = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: task.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

task.form = taskForm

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
* @see \Domain\Plans\Http\Controllers\PlansController::graph
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/graph'
*/
const graphf22ac5437740d1d553a30f8ad93f6b26 = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: graphf22ac5437740d1d553a30f8ad93f6b26.url(args, options),
    method: 'get',
})

graphf22ac5437740d1d553a30f8ad93f6b26.definition = {
    methods: ["get","head"],
    url: '/plans/{plan}/graph',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Controllers\PlansController::graph
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/graph'
*/
graphf22ac5437740d1d553a30f8ad93f6b26.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return graphf22ac5437740d1d553a30f8ad93f6b26.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\PlansController::graph
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/graph'
*/
graphf22ac5437740d1d553a30f8ad93f6b26.get = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: graphf22ac5437740d1d553a30f8ad93f6b26.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::graph
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/graph'
*/
graphf22ac5437740d1d553a30f8ad93f6b26.head = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: graphf22ac5437740d1d553a30f8ad93f6b26.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::graph
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/graph'
*/
const graphf22ac5437740d1d553a30f8ad93f6b26Form = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: graphf22ac5437740d1d553a30f8ad93f6b26.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::graph
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/graph'
*/
graphf22ac5437740d1d553a30f8ad93f6b26Form.get = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: graphf22ac5437740d1d553a30f8ad93f6b26.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::graph
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/graph'
*/
graphf22ac5437740d1d553a30f8ad93f6b26Form.head = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: graphf22ac5437740d1d553a30f8ad93f6b26.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

graphf22ac5437740d1d553a30f8ad93f6b26.form = graphf22ac5437740d1d553a30f8ad93f6b26Form
/**
* @see \Domain\Plans\Http\Controllers\PlansController::graph
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/graph/{node}'
*/
const graph5b295986128933f101800e36932cfa6f = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: graph5b295986128933f101800e36932cfa6f.url(args, options),
    method: 'get',
})

graph5b295986128933f101800e36932cfa6f.definition = {
    methods: ["get","head"],
    url: '/plans/{plan}/graph/{node}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Controllers\PlansController::graph
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/graph/{node}'
*/
graph5b295986128933f101800e36932cfa6f.url = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions) => {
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

    return graph5b295986128933f101800e36932cfa6f.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace('{node}', parsedArgs.node.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\PlansController::graph
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/graph/{node}'
*/
graph5b295986128933f101800e36932cfa6f.get = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: graph5b295986128933f101800e36932cfa6f.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::graph
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/graph/{node}'
*/
graph5b295986128933f101800e36932cfa6f.head = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: graph5b295986128933f101800e36932cfa6f.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::graph
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/graph/{node}'
*/
const graph5b295986128933f101800e36932cfa6fForm = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: graph5b295986128933f101800e36932cfa6f.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::graph
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/graph/{node}'
*/
graph5b295986128933f101800e36932cfa6fForm.get = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: graph5b295986128933f101800e36932cfa6f.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::graph
* @see domain/Plans/src/Http/Controllers/PlansController.php:30
* @route '/plans/{plan}/graph/{node}'
*/
graph5b295986128933f101800e36932cfa6fForm.head = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: graph5b295986128933f101800e36932cfa6f.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

graph5b295986128933f101800e36932cfa6f.form = graph5b295986128933f101800e36932cfa6fForm

/**
* Multiple routes resolve to \Domain\Plans\Http\Controllers\PlansController::graph, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `graph['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
export const graph = {
    '/plans/{plan}/graph': graphf22ac5437740d1d553a30f8ad93f6b26,
    '/plans/{plan}/graph/{node}': graph5b295986128933f101800e36932cfa6f,
}

/**
* @see \Domain\Plans\Http\Controllers\PlansController::phase
* @see domain/Plans/src/Http/Controllers/PlansController.php:35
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
* @see domain/Plans/src/Http/Controllers/PlansController.php:35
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
* @see domain/Plans/src/Http/Controllers/PlansController.php:35
* @route '/plans/{plan}/phases/{phase}'
*/
phase.get = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: phase.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::phase
* @see domain/Plans/src/Http/Controllers/PlansController.php:35
* @route '/plans/{plan}/phases/{phase}'
*/
phase.head = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: phase.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::phase
* @see domain/Plans/src/Http/Controllers/PlansController.php:35
* @route '/plans/{plan}/phases/{phase}'
*/
const phaseForm = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: phase.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::phase
* @see domain/Plans/src/Http/Controllers/PlansController.php:35
* @route '/plans/{plan}/phases/{phase}'
*/
phaseForm.get = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: phase.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::phase
* @see domain/Plans/src/Http/Controllers/PlansController.php:35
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

const PlansController = { index, task, plan, graph, phase }

export default PlansController