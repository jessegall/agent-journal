import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\RetireRulePageController::__invoke
* @see app/Http/Controllers/RetireRulePageController.php:19
* @route '/processes/rules/{rule}/retirement'
*/
const RetireRulePageController = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RetireRulePageController.url(args, options),
    method: 'post',
})

RetireRulePageController.definition = {
    methods: ["post"],
    url: '/processes/rules/{rule}/retirement',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\RetireRulePageController::__invoke
* @see app/Http/Controllers/RetireRulePageController.php:19
* @route '/processes/rules/{rule}/retirement'
*/
RetireRulePageController.url = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RetireRulePageController.definition.url
            .replace('{rule}', parsedArgs.rule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RetireRulePageController::__invoke
* @see app/Http/Controllers/RetireRulePageController.php:19
* @route '/processes/rules/{rule}/retirement'
*/
RetireRulePageController.post = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RetireRulePageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RetireRulePageController::__invoke
* @see app/Http/Controllers/RetireRulePageController.php:19
* @route '/processes/rules/{rule}/retirement'
*/
const RetireRulePageControllerForm = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RetireRulePageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RetireRulePageController::__invoke
* @see app/Http/Controllers/RetireRulePageController.php:19
* @route '/processes/rules/{rule}/retirement'
*/
RetireRulePageControllerForm.post = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RetireRulePageController.url(args, options),
    method: 'post',
})

RetireRulePageController.form = RetireRulePageControllerForm

export default RetireRulePageController