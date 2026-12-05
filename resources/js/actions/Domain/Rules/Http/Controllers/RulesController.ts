import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Rules\Http\Controllers\RulesController::index
* @see domain/Rules/src/Http/Controllers/RulesController.php:15
* @route '/rules'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/rules',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Rules\Http\Controllers\RulesController::index
* @see domain/Rules/src/Http/Controllers/RulesController.php:15
* @route '/rules'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Rules\Http\Controllers\RulesController::index
* @see domain/Rules/src/Http/Controllers/RulesController.php:15
* @route '/rules'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::index
* @see domain/Rules/src/Http/Controllers/RulesController.php:15
* @route '/rules'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::index
* @see domain/Rules/src/Http/Controllers/RulesController.php:15
* @route '/rules'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::index
* @see domain/Rules/src/Http/Controllers/RulesController.php:15
* @route '/rules'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::index
* @see domain/Rules/src/Http/Controllers/RulesController.php:15
* @route '/rules'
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
* @see \Domain\Rules\Http\Controllers\RulesController::rule
* @see domain/Rules/src/Http/Controllers/RulesController.php:20
* @route '/rules/{rule}'
*/
export const rule = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: rule.url(args, options),
    method: 'get',
})

rule.definition = {
    methods: ["get","head"],
    url: '/rules/{rule}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Rules\Http\Controllers\RulesController::rule
* @see domain/Rules/src/Http/Controllers/RulesController.php:20
* @route '/rules/{rule}'
*/
rule.url = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { rule: args }
    }

    if (Array.isArray(args)) {
        args = {
            rule: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        rule: args.rule,
    }

    return rule.definition.url
            .replace('{rule}', parsedArgs.rule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Rules\Http\Controllers\RulesController::rule
* @see domain/Rules/src/Http/Controllers/RulesController.php:20
* @route '/rules/{rule}'
*/
rule.get = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: rule.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::rule
* @see domain/Rules/src/Http/Controllers/RulesController.php:20
* @route '/rules/{rule}'
*/
rule.head = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: rule.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::rule
* @see domain/Rules/src/Http/Controllers/RulesController.php:20
* @route '/rules/{rule}'
*/
const ruleForm = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: rule.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::rule
* @see domain/Rules/src/Http/Controllers/RulesController.php:20
* @route '/rules/{rule}'
*/
ruleForm.get = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: rule.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::rule
* @see domain/Rules/src/Http/Controllers/RulesController.php:20
* @route '/rules/{rule}'
*/
ruleForm.head = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: rule.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

rule.form = ruleForm

const RulesController = { index, rule }

export default RulesController