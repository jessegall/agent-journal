import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Rules\Http\Controllers\UpdateRuleStatusController::__invoke
* @see domain/Rules/src/Http/Controllers/UpdateRuleStatusController.php:27
* @route '/rules/{rule}/status'
*/
const UpdateRuleStatusController = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateRuleStatusController.url(args, options),
    method: 'post',
})

UpdateRuleStatusController.definition = {
    methods: ["post"],
    url: '/rules/{rule}/status',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Rules\Http\Controllers\UpdateRuleStatusController::__invoke
* @see domain/Rules/src/Http/Controllers/UpdateRuleStatusController.php:27
* @route '/rules/{rule}/status'
*/
UpdateRuleStatusController.url = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return UpdateRuleStatusController.definition.url
            .replace('{rule}', parsedArgs.rule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Rules\Http\Controllers\UpdateRuleStatusController::__invoke
* @see domain/Rules/src/Http/Controllers/UpdateRuleStatusController.php:27
* @route '/rules/{rule}/status'
*/
UpdateRuleStatusController.post = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateRuleStatusController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Rules\Http\Controllers\UpdateRuleStatusController::__invoke
* @see domain/Rules/src/Http/Controllers/UpdateRuleStatusController.php:27
* @route '/rules/{rule}/status'
*/
const UpdateRuleStatusControllerForm = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateRuleStatusController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Rules\Http\Controllers\UpdateRuleStatusController::__invoke
* @see domain/Rules/src/Http/Controllers/UpdateRuleStatusController.php:27
* @route '/rules/{rule}/status'
*/
UpdateRuleStatusControllerForm.post = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateRuleStatusController.url(args, options),
    method: 'post',
})

UpdateRuleStatusController.form = UpdateRuleStatusControllerForm

export default UpdateRuleStatusController