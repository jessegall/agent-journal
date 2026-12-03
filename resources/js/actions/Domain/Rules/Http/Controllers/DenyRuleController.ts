import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Rules\Http\Controllers\DenyRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/DenyRuleController.php:22
* @route '/rules/{rule}/deny'
*/
const DenyRuleController = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: DenyRuleController.url(args, options),
    method: 'patch',
})

DenyRuleController.definition = {
    methods: ["patch"],
    url: '/rules/{rule}/deny',
} satisfies RouteDefinition<["patch"]>

/**
* @see \Domain\Rules\Http\Controllers\DenyRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/DenyRuleController.php:22
* @route '/rules/{rule}/deny'
*/
DenyRuleController.url = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return DenyRuleController.definition.url
            .replace('{rule}', parsedArgs.rule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Rules\Http\Controllers\DenyRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/DenyRuleController.php:22
* @route '/rules/{rule}/deny'
*/
DenyRuleController.patch = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: DenyRuleController.url(args, options),
    method: 'patch',
})

/**
* @see \Domain\Rules\Http\Controllers\DenyRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/DenyRuleController.php:22
* @route '/rules/{rule}/deny'
*/
const DenyRuleControllerForm = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DenyRuleController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Domain\Rules\Http\Controllers\DenyRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/DenyRuleController.php:22
* @route '/rules/{rule}/deny'
*/
DenyRuleControllerForm.patch = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DenyRuleController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

DenyRuleController.form = DenyRuleControllerForm

export default DenyRuleController