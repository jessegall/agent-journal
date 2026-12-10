import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Rules\Http\Controllers\RulesController::list
* @see domain/Rules/src/Http/Controllers/RulesController.php:19
* @route '/rules'
*/
export const list = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: list.url(options),
    method: 'get',
})

list.definition = {
    methods: ["get","head"],
    url: '/rules',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Rules\Http\Controllers\RulesController::list
* @see domain/Rules/src/Http/Controllers/RulesController.php:19
* @route '/rules'
*/
list.url = (options?: RouteQueryOptions) => {
    return list.definition.url + queryParams(options)
}

/**
* @see \Domain\Rules\Http\Controllers\RulesController::list
* @see domain/Rules/src/Http/Controllers/RulesController.php:19
* @route '/rules'
*/
list.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: list.url(options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::list
* @see domain/Rules/src/Http/Controllers/RulesController.php:19
* @route '/rules'
*/
list.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: list.url(options),
    method: 'head',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::list
* @see domain/Rules/src/Http/Controllers/RulesController.php:19
* @route '/rules'
*/
const listForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url(options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::list
* @see domain/Rules/src/Http/Controllers/RulesController.php:19
* @route '/rules'
*/
listForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url(options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::list
* @see domain/Rules/src/Http/Controllers/RulesController.php:19
* @route '/rules'
*/
listForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

list.form = listForm

/**
* @see \Domain\Rules\Http\Controllers\RulesController::rule
* @see domain/Rules/src/Http/Controllers/RulesController.php:24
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
* @see domain/Rules/src/Http/Controllers/RulesController.php:24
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
* @see domain/Rules/src/Http/Controllers/RulesController.php:24
* @route '/rules/{rule}'
*/
rule.get = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: rule.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::rule
* @see domain/Rules/src/Http/Controllers/RulesController.php:24
* @route '/rules/{rule}'
*/
rule.head = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: rule.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::rule
* @see domain/Rules/src/Http/Controllers/RulesController.php:24
* @route '/rules/{rule}'
*/
const ruleForm = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: rule.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::rule
* @see domain/Rules/src/Http/Controllers/RulesController.php:24
* @route '/rules/{rule}'
*/
ruleForm.get = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: rule.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::rule
* @see domain/Rules/src/Http/Controllers/RulesController.php:24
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

/**
* @see \Domain\Rules\Http\Controllers\ApproveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/ApproveRuleController.php:25
* @route '/rules/{rule}/approve'
*/
export const approve = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: approve.url(args, options),
    method: 'patch',
})

approve.definition = {
    methods: ["patch"],
    url: '/rules/{rule}/approve',
} satisfies RouteDefinition<["patch"]>

/**
* @see \Domain\Rules\Http\Controllers\ApproveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/ApproveRuleController.php:25
* @route '/rules/{rule}/approve'
*/
approve.url = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return approve.definition.url
            .replace('{rule}', parsedArgs.rule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Rules\Http\Controllers\ApproveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/ApproveRuleController.php:25
* @route '/rules/{rule}/approve'
*/
approve.patch = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: approve.url(args, options),
    method: 'patch',
})

/**
* @see \Domain\Rules\Http\Controllers\ApproveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/ApproveRuleController.php:25
* @route '/rules/{rule}/approve'
*/
const approveForm = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approve.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Domain\Rules\Http\Controllers\ApproveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/ApproveRuleController.php:25
* @route '/rules/{rule}/approve'
*/
approveForm.patch = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approve.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

approve.form = approveForm

/**
* @see \Domain\Rules\Http\Controllers\DenyRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/DenyRuleController.php:24
* @route '/rules/{rule}/deny'
*/
export const deny = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: deny.url(args, options),
    method: 'patch',
})

deny.definition = {
    methods: ["patch"],
    url: '/rules/{rule}/deny',
} satisfies RouteDefinition<["patch"]>

/**
* @see \Domain\Rules\Http\Controllers\DenyRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/DenyRuleController.php:24
* @route '/rules/{rule}/deny'
*/
deny.url = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return deny.definition.url
            .replace('{rule}', parsedArgs.rule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Rules\Http\Controllers\DenyRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/DenyRuleController.php:24
* @route '/rules/{rule}/deny'
*/
deny.patch = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: deny.url(args, options),
    method: 'patch',
})

/**
* @see \Domain\Rules\Http\Controllers\DenyRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/DenyRuleController.php:24
* @route '/rules/{rule}/deny'
*/
const denyForm = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: deny.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Domain\Rules\Http\Controllers\DenyRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/DenyRuleController.php:24
* @route '/rules/{rule}/deny'
*/
denyForm.patch = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: deny.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

deny.form = denyForm

/**
* @see \Domain\Rules\Http\Controllers\RemoveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/RemoveRuleController.php:20
* @route '/rules/{rule}'
*/
export const remove = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: remove.url(args, options),
    method: 'delete',
})

remove.definition = {
    methods: ["delete"],
    url: '/rules/{rule}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \Domain\Rules\Http\Controllers\RemoveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/RemoveRuleController.php:20
* @route '/rules/{rule}'
*/
remove.url = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return remove.definition.url
            .replace('{rule}', parsedArgs.rule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Rules\Http\Controllers\RemoveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/RemoveRuleController.php:20
* @route '/rules/{rule}'
*/
remove.delete = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: remove.url(args, options),
    method: 'delete',
})

/**
* @see \Domain\Rules\Http\Controllers\RemoveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/RemoveRuleController.php:20
* @route '/rules/{rule}'
*/
const removeForm = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: remove.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Domain\Rules\Http\Controllers\RemoveRuleController::__invoke
* @see domain/Rules/src/Http/Controllers/RemoveRuleController.php:20
* @route '/rules/{rule}'
*/
removeForm.delete = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: remove.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

remove.form = removeForm

const rules = {
    list: Object.assign(list, list),
    rule: Object.assign(rule, rule),
    approve: Object.assign(approve, approve),
    deny: Object.assign(deny, deny),
    remove: Object.assign(remove, remove),
}

export default rules