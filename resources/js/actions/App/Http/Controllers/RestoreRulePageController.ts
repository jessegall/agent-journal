import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\RestoreRulePageController::__invoke
* @see app/Http/Controllers/RestoreRulePageController.php:19
* @route '/processes/rules/{rule}/restoration'
*/
const RestoreRulePageController = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RestoreRulePageController.url(args, options),
    method: 'post',
})

RestoreRulePageController.definition = {
    methods: ["post"],
    url: '/processes/rules/{rule}/restoration',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\RestoreRulePageController::__invoke
* @see app/Http/Controllers/RestoreRulePageController.php:19
* @route '/processes/rules/{rule}/restoration'
*/
RestoreRulePageController.url = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RestoreRulePageController.definition.url
            .replace('{rule}', parsedArgs.rule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RestoreRulePageController::__invoke
* @see app/Http/Controllers/RestoreRulePageController.php:19
* @route '/processes/rules/{rule}/restoration'
*/
RestoreRulePageController.post = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RestoreRulePageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RestoreRulePageController::__invoke
* @see app/Http/Controllers/RestoreRulePageController.php:19
* @route '/processes/rules/{rule}/restoration'
*/
const RestoreRulePageControllerForm = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RestoreRulePageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RestoreRulePageController::__invoke
* @see app/Http/Controllers/RestoreRulePageController.php:19
* @route '/processes/rules/{rule}/restoration'
*/
RestoreRulePageControllerForm.post = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RestoreRulePageController.url(args, options),
    method: 'post',
})

RestoreRulePageController.form = RestoreRulePageControllerForm

export default RestoreRulePageController