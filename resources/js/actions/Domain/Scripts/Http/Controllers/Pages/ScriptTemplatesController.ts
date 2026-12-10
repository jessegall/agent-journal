import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::index
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:19
* @route '/scripts'
*/
const indexe01f7fa0166704d728762cc90ac64200 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexe01f7fa0166704d728762cc90ac64200.url(options),
    method: 'get',
})

indexe01f7fa0166704d728762cc90ac64200.definition = {
    methods: ["get","head"],
    url: '/scripts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::index
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:19
* @route '/scripts'
*/
indexe01f7fa0166704d728762cc90ac64200.url = (options?: RouteQueryOptions) => {
    return indexe01f7fa0166704d728762cc90ac64200.definition.url + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::index
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:19
* @route '/scripts'
*/
indexe01f7fa0166704d728762cc90ac64200.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexe01f7fa0166704d728762cc90ac64200.url(options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::index
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:19
* @route '/scripts'
*/
indexe01f7fa0166704d728762cc90ac64200.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: indexe01f7fa0166704d728762cc90ac64200.url(options),
    method: 'head',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::index
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:19
* @route '/scripts'
*/
const indexe01f7fa0166704d728762cc90ac64200Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexe01f7fa0166704d728762cc90ac64200.url(options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::index
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:19
* @route '/scripts'
*/
indexe01f7fa0166704d728762cc90ac64200Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexe01f7fa0166704d728762cc90ac64200.url(options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::index
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:19
* @route '/scripts'
*/
indexe01f7fa0166704d728762cc90ac64200Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexe01f7fa0166704d728762cc90ac64200.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

indexe01f7fa0166704d728762cc90ac64200.form = indexe01f7fa0166704d728762cc90ac64200Form
/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::index
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:19
* @route '/scripts/examples'
*/
const indexae46f36c5e74b792adcca14051077448 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexae46f36c5e74b792adcca14051077448.url(options),
    method: 'get',
})

indexae46f36c5e74b792adcca14051077448.definition = {
    methods: ["get","head"],
    url: '/scripts/examples',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::index
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:19
* @route '/scripts/examples'
*/
indexae46f36c5e74b792adcca14051077448.url = (options?: RouteQueryOptions) => {
    return indexae46f36c5e74b792adcca14051077448.definition.url + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::index
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:19
* @route '/scripts/examples'
*/
indexae46f36c5e74b792adcca14051077448.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexae46f36c5e74b792adcca14051077448.url(options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::index
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:19
* @route '/scripts/examples'
*/
indexae46f36c5e74b792adcca14051077448.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: indexae46f36c5e74b792adcca14051077448.url(options),
    method: 'head',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::index
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:19
* @route '/scripts/examples'
*/
const indexae46f36c5e74b792adcca14051077448Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexae46f36c5e74b792adcca14051077448.url(options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::index
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:19
* @route '/scripts/examples'
*/
indexae46f36c5e74b792adcca14051077448Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexae46f36c5e74b792adcca14051077448.url(options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::index
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:19
* @route '/scripts/examples'
*/
indexae46f36c5e74b792adcca14051077448Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexae46f36c5e74b792adcca14051077448.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

indexae46f36c5e74b792adcca14051077448.form = indexae46f36c5e74b792adcca14051077448Form

/**
* Multiple routes resolve to \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::index, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `index['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
export const index = {
    '/scripts': indexe01f7fa0166704d728762cc90ac64200,
    '/scripts/examples': indexae46f36c5e74b792adcca14051077448,
}

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::example
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:29
* @route '/scripts/examples/{example}'
*/
export const example = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: example.url(args, options),
    method: 'get',
})

example.definition = {
    methods: ["get","head"],
    url: '/scripts/examples/{example}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::example
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:29
* @route '/scripts/examples/{example}'
*/
example.url = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return example.definition.url
            .replace('{example}', parsedArgs.example.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::example
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:29
* @route '/scripts/examples/{example}'
*/
example.get = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: example.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::example
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:29
* @route '/scripts/examples/{example}'
*/
example.head = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: example.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::example
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:29
* @route '/scripts/examples/{example}'
*/
const exampleForm = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: example.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::example
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:29
* @route '/scripts/examples/{example}'
*/
exampleForm.get = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: example.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::example
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:29
* @route '/scripts/examples/{example}'
*/
exampleForm.head = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: example.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

example.form = exampleForm

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::template
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:24
* @route '/scripts/templates/{template}'
*/
export const template = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: template.url(args, options),
    method: 'get',
})

template.definition = {
    methods: ["get","head"],
    url: '/scripts/templates/{template}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::template
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:24
* @route '/scripts/templates/{template}'
*/
template.url = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return template.definition.url
            .replace('{template}', parsedArgs.template.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::template
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:24
* @route '/scripts/templates/{template}'
*/
template.get = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: template.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::template
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:24
* @route '/scripts/templates/{template}'
*/
template.head = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: template.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::template
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:24
* @route '/scripts/templates/{template}'
*/
const templateForm = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: template.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::template
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:24
* @route '/scripts/templates/{template}'
*/
templateForm.get = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: template.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::template
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:24
* @route '/scripts/templates/{template}'
*/
templateForm.head = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: template.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

template.form = templateForm

const ScriptTemplatesController = { index, example, template }

export default ScriptTemplatesController