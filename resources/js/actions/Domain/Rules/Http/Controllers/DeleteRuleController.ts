import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Rules\Http\Controllers\DeleteRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/DeleteRuleController.php:27
* @route '/rules/{rule}/remove'
*/
const DeleteRuleController = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteRuleController.url(args, options),
    method: 'post',
})

DeleteRuleController.definition = {
    methods: ["post"],
    url: '/rules/{rule}/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Rules\Http\Controllers\DeleteRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/DeleteRuleController.php:27
* @route '/rules/{rule}/remove'
*/
DeleteRuleController.url = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return DeleteRuleController.definition.url
            .replace('{rule}', parsedArgs.rule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Rules\Http\Controllers\DeleteRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/DeleteRuleController.php:27
* @route '/rules/{rule}/remove'
*/
DeleteRuleController.post = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DeleteRuleController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Rules\Http\Controllers\DeleteRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/DeleteRuleController.php:27
* @route '/rules/{rule}/remove'
*/
const DeleteRuleControllerForm = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DeleteRuleController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Rules\Http\Controllers\DeleteRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/DeleteRuleController.php:27
* @route '/rules/{rule}/remove'
*/
DeleteRuleControllerForm.post = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DeleteRuleController.url(args, options),
    method: 'post',
})

DeleteRuleController.form = DeleteRuleControllerForm

export default DeleteRuleController