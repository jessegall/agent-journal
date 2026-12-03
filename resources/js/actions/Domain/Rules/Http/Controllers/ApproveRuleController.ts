import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Rules\Http\Controllers\ApproveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/ApproveRuleController.php:23
* @route '/rules/{rule}/approve'
*/
const ApproveRuleController = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: ApproveRuleController.url(args, options),
    method: 'patch',
})

ApproveRuleController.definition = {
    methods: ["patch"],
    url: '/rules/{rule}/approve',
} satisfies RouteDefinition<["patch"]>

/**
* @see \Domain\Rules\Http\Controllers\ApproveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/ApproveRuleController.php:23
* @route '/rules/{rule}/approve'
*/
ApproveRuleController.url = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ApproveRuleController.definition.url
            .replace('{rule}', parsedArgs.rule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Rules\Http\Controllers\ApproveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/ApproveRuleController.php:23
* @route '/rules/{rule}/approve'
*/
ApproveRuleController.patch = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: ApproveRuleController.url(args, options),
    method: 'patch',
})

/**
* @see \Domain\Rules\Http\Controllers\ApproveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/ApproveRuleController.php:23
* @route '/rules/{rule}/approve'
*/
const ApproveRuleControllerForm = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ApproveRuleController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Domain\Rules\Http\Controllers\ApproveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/ApproveRuleController.php:23
* @route '/rules/{rule}/approve'
*/
ApproveRuleControllerForm.patch = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ApproveRuleController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

ApproveRuleController.form = ApproveRuleControllerForm

export default ApproveRuleController