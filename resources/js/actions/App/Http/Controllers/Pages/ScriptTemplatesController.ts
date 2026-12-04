import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts'
*/
const ScriptTemplatesControllere01f7fa0166704d728762cc90ac64200 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ScriptTemplatesControllere01f7fa0166704d728762cc90ac64200.url(options),
    method: 'get',
})

ScriptTemplatesControllere01f7fa0166704d728762cc90ac64200.definition = {
    methods: ["get","head"],
    url: '/scripts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts'
*/
ScriptTemplatesControllere01f7fa0166704d728762cc90ac64200.url = (options?: RouteQueryOptions) => {
    return ScriptTemplatesControllere01f7fa0166704d728762cc90ac64200.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts'
*/
ScriptTemplatesControllere01f7fa0166704d728762cc90ac64200.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ScriptTemplatesControllere01f7fa0166704d728762cc90ac64200.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts'
*/
ScriptTemplatesControllere01f7fa0166704d728762cc90ac64200.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ScriptTemplatesControllere01f7fa0166704d728762cc90ac64200.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts'
*/
const ScriptTemplatesControllere01f7fa0166704d728762cc90ac64200Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptTemplatesControllere01f7fa0166704d728762cc90ac64200.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts'
*/
ScriptTemplatesControllere01f7fa0166704d728762cc90ac64200Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptTemplatesControllere01f7fa0166704d728762cc90ac64200.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts'
*/
ScriptTemplatesControllere01f7fa0166704d728762cc90ac64200Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptTemplatesControllere01f7fa0166704d728762cc90ac64200.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ScriptTemplatesControllere01f7fa0166704d728762cc90ac64200.form = ScriptTemplatesControllere01f7fa0166704d728762cc90ac64200Form
/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/examples'
*/
const ScriptTemplatesControllerae46f36c5e74b792adcca14051077448 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ScriptTemplatesControllerae46f36c5e74b792adcca14051077448.url(options),
    method: 'get',
})

ScriptTemplatesControllerae46f36c5e74b792adcca14051077448.definition = {
    methods: ["get","head"],
    url: '/scripts/examples',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/examples'
*/
ScriptTemplatesControllerae46f36c5e74b792adcca14051077448.url = (options?: RouteQueryOptions) => {
    return ScriptTemplatesControllerae46f36c5e74b792adcca14051077448.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/examples'
*/
ScriptTemplatesControllerae46f36c5e74b792adcca14051077448.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ScriptTemplatesControllerae46f36c5e74b792adcca14051077448.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/examples'
*/
ScriptTemplatesControllerae46f36c5e74b792adcca14051077448.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ScriptTemplatesControllerae46f36c5e74b792adcca14051077448.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/examples'
*/
const ScriptTemplatesControllerae46f36c5e74b792adcca14051077448Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptTemplatesControllerae46f36c5e74b792adcca14051077448.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/examples'
*/
ScriptTemplatesControllerae46f36c5e74b792adcca14051077448Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptTemplatesControllerae46f36c5e74b792adcca14051077448.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/examples'
*/
ScriptTemplatesControllerae46f36c5e74b792adcca14051077448Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptTemplatesControllerae46f36c5e74b792adcca14051077448.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ScriptTemplatesControllerae46f36c5e74b792adcca14051077448.form = ScriptTemplatesControllerae46f36c5e74b792adcca14051077448Form
/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/examples/{example}'
*/
const ScriptTemplatesController96944895dbce3f9028b74274d6c11386 = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ScriptTemplatesController96944895dbce3f9028b74274d6c11386.url(args, options),
    method: 'get',
})

ScriptTemplatesController96944895dbce3f9028b74274d6c11386.definition = {
    methods: ["get","head"],
    url: '/scripts/examples/{example}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/examples/{example}'
*/
ScriptTemplatesController96944895dbce3f9028b74274d6c11386.url = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { example: args }
    }

    if (Array.isArray(args)) {
        args = {
            example: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        example: args.example,
    }

    return ScriptTemplatesController96944895dbce3f9028b74274d6c11386.definition.url
            .replace('{example}', parsedArgs.example.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/examples/{example}'
*/
ScriptTemplatesController96944895dbce3f9028b74274d6c11386.get = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ScriptTemplatesController96944895dbce3f9028b74274d6c11386.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/examples/{example}'
*/
ScriptTemplatesController96944895dbce3f9028b74274d6c11386.head = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ScriptTemplatesController96944895dbce3f9028b74274d6c11386.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/examples/{example}'
*/
const ScriptTemplatesController96944895dbce3f9028b74274d6c11386Form = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptTemplatesController96944895dbce3f9028b74274d6c11386.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/examples/{example}'
*/
ScriptTemplatesController96944895dbce3f9028b74274d6c11386Form.get = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptTemplatesController96944895dbce3f9028b74274d6c11386.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/examples/{example}'
*/
ScriptTemplatesController96944895dbce3f9028b74274d6c11386Form.head = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptTemplatesController96944895dbce3f9028b74274d6c11386.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ScriptTemplatesController96944895dbce3f9028b74274d6c11386.form = ScriptTemplatesController96944895dbce3f9028b74274d6c11386Form
/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/templates/{template}'
*/
const ScriptTemplatesController5d1f90fce1f1ea70e8bc4179466842e3 = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ScriptTemplatesController5d1f90fce1f1ea70e8bc4179466842e3.url(args, options),
    method: 'get',
})

ScriptTemplatesController5d1f90fce1f1ea70e8bc4179466842e3.definition = {
    methods: ["get","head"],
    url: '/scripts/templates/{template}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/templates/{template}'
*/
ScriptTemplatesController5d1f90fce1f1ea70e8bc4179466842e3.url = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { template: args }
    }

    if (Array.isArray(args)) {
        args = {
            template: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        template: args.template,
    }

    return ScriptTemplatesController5d1f90fce1f1ea70e8bc4179466842e3.definition.url
            .replace('{template}', parsedArgs.template.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/templates/{template}'
*/
ScriptTemplatesController5d1f90fce1f1ea70e8bc4179466842e3.get = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ScriptTemplatesController5d1f90fce1f1ea70e8bc4179466842e3.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/templates/{template}'
*/
ScriptTemplatesController5d1f90fce1f1ea70e8bc4179466842e3.head = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ScriptTemplatesController5d1f90fce1f1ea70e8bc4179466842e3.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/templates/{template}'
*/
const ScriptTemplatesController5d1f90fce1f1ea70e8bc4179466842e3Form = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptTemplatesController5d1f90fce1f1ea70e8bc4179466842e3.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/templates/{template}'
*/
ScriptTemplatesController5d1f90fce1f1ea70e8bc4179466842e3Form.get = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptTemplatesController5d1f90fce1f1ea70e8bc4179466842e3.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ScriptTemplatesController::__invoke
* @see Http/Controllers/Pages/ScriptTemplatesController.php:14
* @route '/scripts/templates/{template}'
*/
ScriptTemplatesController5d1f90fce1f1ea70e8bc4179466842e3Form.head = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ScriptTemplatesController5d1f90fce1f1ea70e8bc4179466842e3.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ScriptTemplatesController5d1f90fce1f1ea70e8bc4179466842e3.form = ScriptTemplatesController5d1f90fce1f1ea70e8bc4179466842e3Form

/**
* Multiple routes resolve to \App\Http\Controllers\Pages\ScriptTemplatesController::ScriptTemplatesController, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `ScriptTemplatesController['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
const ScriptTemplatesController = {
    '/scripts': ScriptTemplatesControllere01f7fa0166704d728762cc90ac64200,
    '/scripts/examples': ScriptTemplatesControllerae46f36c5e74b792adcca14051077448,
    '/scripts/examples/{example}': ScriptTemplatesController96944895dbce3f9028b74274d6c11386,
    '/scripts/templates/{template}': ScriptTemplatesController5d1f90fce1f1ea70e8bc4179466842e3,
}

export default ScriptTemplatesController