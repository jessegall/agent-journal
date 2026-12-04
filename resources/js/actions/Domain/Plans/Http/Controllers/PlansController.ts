import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans'
*/
const PlansController83d848119eb8adb7b24b034fc479d558 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PlansController83d848119eb8adb7b24b034fc479d558.url(options),
    method: 'get',
})

PlansController83d848119eb8adb7b24b034fc479d558.definition = {
    methods: ["get","head"],
    url: '/plans',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans'
*/
PlansController83d848119eb8adb7b24b034fc479d558.url = (options?: RouteQueryOptions) => {
    return PlansController83d848119eb8adb7b24b034fc479d558.definition.url + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans'
*/
PlansController83d848119eb8adb7b24b034fc479d558.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PlansController83d848119eb8adb7b24b034fc479d558.url(options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans'
*/
PlansController83d848119eb8adb7b24b034fc479d558.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: PlansController83d848119eb8adb7b24b034fc479d558.url(options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans'
*/
const PlansController83d848119eb8adb7b24b034fc479d558Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansController83d848119eb8adb7b24b034fc479d558.url(options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans'
*/
PlansController83d848119eb8adb7b24b034fc479d558Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansController83d848119eb8adb7b24b034fc479d558.url(options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans'
*/
PlansController83d848119eb8adb7b24b034fc479d558Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansController83d848119eb8adb7b24b034fc479d558.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

PlansController83d848119eb8adb7b24b034fc479d558.form = PlansController83d848119eb8adb7b24b034fc479d558Form
/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/tasks/{task}'
*/
const PlansControllerfc6a18936596d91ee702fe88839ba634 = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PlansControllerfc6a18936596d91ee702fe88839ba634.url(args, options),
    method: 'get',
})

PlansControllerfc6a18936596d91ee702fe88839ba634.definition = {
    methods: ["get","head"],
    url: '/plans/{plan}/tasks/{task}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/tasks/{task}'
*/
PlansControllerfc6a18936596d91ee702fe88839ba634.url = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions) => {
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

    return PlansControllerfc6a18936596d91ee702fe88839ba634.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/tasks/{task}'
*/
PlansControllerfc6a18936596d91ee702fe88839ba634.get = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PlansControllerfc6a18936596d91ee702fe88839ba634.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/tasks/{task}'
*/
PlansControllerfc6a18936596d91ee702fe88839ba634.head = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: PlansControllerfc6a18936596d91ee702fe88839ba634.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/tasks/{task}'
*/
const PlansControllerfc6a18936596d91ee702fe88839ba634Form = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansControllerfc6a18936596d91ee702fe88839ba634.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/tasks/{task}'
*/
PlansControllerfc6a18936596d91ee702fe88839ba634Form.get = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansControllerfc6a18936596d91ee702fe88839ba634.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/tasks/{task}'
*/
PlansControllerfc6a18936596d91ee702fe88839ba634Form.head = (args: { plan: string | number, task: string | number } | [plan: string | number, task: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansControllerfc6a18936596d91ee702fe88839ba634.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

PlansControllerfc6a18936596d91ee702fe88839ba634.form = PlansControllerfc6a18936596d91ee702fe88839ba634Form
/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}'
*/
const PlansControllera4c970029289c363c5033645c6099fac = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PlansControllera4c970029289c363c5033645c6099fac.url(args, options),
    method: 'get',
})

PlansControllera4c970029289c363c5033645c6099fac.definition = {
    methods: ["get","head"],
    url: '/plans/{plan}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}'
*/
PlansControllera4c970029289c363c5033645c6099fac.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return PlansControllera4c970029289c363c5033645c6099fac.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}'
*/
PlansControllera4c970029289c363c5033645c6099fac.get = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PlansControllera4c970029289c363c5033645c6099fac.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}'
*/
PlansControllera4c970029289c363c5033645c6099fac.head = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: PlansControllera4c970029289c363c5033645c6099fac.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}'
*/
const PlansControllera4c970029289c363c5033645c6099facForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansControllera4c970029289c363c5033645c6099fac.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}'
*/
PlansControllera4c970029289c363c5033645c6099facForm.get = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansControllera4c970029289c363c5033645c6099fac.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}'
*/
PlansControllera4c970029289c363c5033645c6099facForm.head = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansControllera4c970029289c363c5033645c6099fac.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

PlansControllera4c970029289c363c5033645c6099fac.form = PlansControllera4c970029289c363c5033645c6099facForm
/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph'
*/
const PlansControllerf22ac5437740d1d553a30f8ad93f6b26 = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PlansControllerf22ac5437740d1d553a30f8ad93f6b26.url(args, options),
    method: 'get',
})

PlansControllerf22ac5437740d1d553a30f8ad93f6b26.definition = {
    methods: ["get","head"],
    url: '/plans/{plan}/graph',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph'
*/
PlansControllerf22ac5437740d1d553a30f8ad93f6b26.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return PlansControllerf22ac5437740d1d553a30f8ad93f6b26.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph'
*/
PlansControllerf22ac5437740d1d553a30f8ad93f6b26.get = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PlansControllerf22ac5437740d1d553a30f8ad93f6b26.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph'
*/
PlansControllerf22ac5437740d1d553a30f8ad93f6b26.head = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: PlansControllerf22ac5437740d1d553a30f8ad93f6b26.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph'
*/
const PlansControllerf22ac5437740d1d553a30f8ad93f6b26Form = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansControllerf22ac5437740d1d553a30f8ad93f6b26.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph'
*/
PlansControllerf22ac5437740d1d553a30f8ad93f6b26Form.get = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansControllerf22ac5437740d1d553a30f8ad93f6b26.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph'
*/
PlansControllerf22ac5437740d1d553a30f8ad93f6b26Form.head = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansControllerf22ac5437740d1d553a30f8ad93f6b26.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

PlansControllerf22ac5437740d1d553a30f8ad93f6b26.form = PlansControllerf22ac5437740d1d553a30f8ad93f6b26Form
/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph/{node}'
*/
const PlansController5b295986128933f101800e36932cfa6f = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PlansController5b295986128933f101800e36932cfa6f.url(args, options),
    method: 'get',
})

PlansController5b295986128933f101800e36932cfa6f.definition = {
    methods: ["get","head"],
    url: '/plans/{plan}/graph/{node}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph/{node}'
*/
PlansController5b295986128933f101800e36932cfa6f.url = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions) => {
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

    return PlansController5b295986128933f101800e36932cfa6f.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace('{node}', parsedArgs.node.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph/{node}'
*/
PlansController5b295986128933f101800e36932cfa6f.get = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PlansController5b295986128933f101800e36932cfa6f.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph/{node}'
*/
PlansController5b295986128933f101800e36932cfa6f.head = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: PlansController5b295986128933f101800e36932cfa6f.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph/{node}'
*/
const PlansController5b295986128933f101800e36932cfa6fForm = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansController5b295986128933f101800e36932cfa6f.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph/{node}'
*/
PlansController5b295986128933f101800e36932cfa6fForm.get = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansController5b295986128933f101800e36932cfa6f.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/graph/{node}'
*/
PlansController5b295986128933f101800e36932cfa6fForm.head = (args: { plan: string | number, node: string | number } | [plan: string | number, node: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansController5b295986128933f101800e36932cfa6f.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

PlansController5b295986128933f101800e36932cfa6f.form = PlansController5b295986128933f101800e36932cfa6fForm
/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/phases/{phase}'
*/
const PlansController6427c1402913387afb63ac202b2e2317 = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PlansController6427c1402913387afb63ac202b2e2317.url(args, options),
    method: 'get',
})

PlansController6427c1402913387afb63ac202b2e2317.definition = {
    methods: ["get","head"],
    url: '/plans/{plan}/phases/{phase}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/phases/{phase}'
*/
PlansController6427c1402913387afb63ac202b2e2317.url = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions) => {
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

    return PlansController6427c1402913387afb63ac202b2e2317.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace('{phase}', parsedArgs.phase.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/phases/{phase}'
*/
PlansController6427c1402913387afb63ac202b2e2317.get = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PlansController6427c1402913387afb63ac202b2e2317.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/phases/{phase}'
*/
PlansController6427c1402913387afb63ac202b2e2317.head = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: PlansController6427c1402913387afb63ac202b2e2317.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/phases/{phase}'
*/
const PlansController6427c1402913387afb63ac202b2e2317Form = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansController6427c1402913387afb63ac202b2e2317.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/phases/{phase}'
*/
PlansController6427c1402913387afb63ac202b2e2317Form.get = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansController6427c1402913387afb63ac202b2e2317.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Controllers\PlansController::__invoke
* @see domain/Plans/src/Http/Controllers/PlansController.php:16
* @route '/plans/{plan}/phases/{phase}'
*/
PlansController6427c1402913387afb63ac202b2e2317Form.head = (args: { plan: string | number, phase: string | number } | [plan: string | number, phase: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansController6427c1402913387afb63ac202b2e2317.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

PlansController6427c1402913387afb63ac202b2e2317.form = PlansController6427c1402913387afb63ac202b2e2317Form

/**
* Multiple routes resolve to \Domain\Plans\Http\Controllers\PlansController::PlansController, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `PlansController['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
const PlansController = {
    '/plans': PlansController83d848119eb8adb7b24b034fc479d558,
    '/plans/{plan}/tasks/{task}': PlansControllerfc6a18936596d91ee702fe88839ba634,
    '/plans/{plan}': PlansControllera4c970029289c363c5033645c6099fac,
    '/plans/{plan}/graph': PlansControllerf22ac5437740d1d553a30f8ad93f6b26,
    '/plans/{plan}/graph/{node}': PlansController5b295986128933f101800e36932cfa6f,
    '/plans/{plan}/phases/{phase}': PlansController6427c1402913387afb63ac202b2e2317,
}

export default PlansController