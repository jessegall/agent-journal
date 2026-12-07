import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Rules\Http\Controllers\RemoveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/RemoveRuleController.php:17
* @route '/rules/{rule}'
*/
const RemoveRuleController = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RemoveRuleController.url(args, options),
    method: 'delete',
})

RemoveRuleController.definition = {
    methods: ["delete"],
    url: '/rules/{rule}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \Domain\Rules\Http\Controllers\RemoveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/RemoveRuleController.php:17
* @route '/rules/{rule}'
*/
RemoveRuleController.url = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RemoveRuleController.definition.url
            .replace('{rule}', parsedArgs.rule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Rules\Http\Controllers\RemoveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/RemoveRuleController.php:17
* @route '/rules/{rule}'
*/
RemoveRuleController.delete = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RemoveRuleController.url(args, options),
    method: 'delete',
})

/**
* @see \Domain\Rules\Http\Controllers\RemoveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/RemoveRuleController.php:17
* @route '/rules/{rule}'
*/
const RemoveRuleControllerForm = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveRuleController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Domain\Rules\Http\Controllers\RemoveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/RemoveRuleController.php:17
* @route '/rules/{rule}'
*/
RemoveRuleControllerForm.delete = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveRuleController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

RemoveRuleController.form = RemoveRuleControllerForm

export default RemoveRuleController