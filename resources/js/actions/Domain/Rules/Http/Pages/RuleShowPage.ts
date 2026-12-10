import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Rules\Http\Pages\RuleShowPage::__invoke
* @see domain/Rules/src/Http/Pages/RuleShowPage.php:38
* @route '/rules/{rule}'
*/
const RuleShowPage = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RuleShowPage.url(args, options),
    method: 'get',
})

RuleShowPage.definition = {
    methods: ["get","head"],
    url: '/rules/{rule}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Rules\Http\Pages\RuleShowPage::__invoke
* @see domain/Rules/src/Http/Pages/RuleShowPage.php:38
* @route '/rules/{rule}'
*/
RuleShowPage.url = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RuleShowPage.definition.url
            .replace('{rule}', parsedArgs.rule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Rules\Http\Pages\RuleShowPage::__invoke
* @see domain/Rules/src/Http/Pages/RuleShowPage.php:38
* @route '/rules/{rule}'
*/
RuleShowPage.get = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RuleShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Pages\RuleShowPage::__invoke
* @see domain/Rules/src/Http/Pages/RuleShowPage.php:38
* @route '/rules/{rule}'
*/
RuleShowPage.head = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RuleShowPage.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Rules\Http\Pages\RuleShowPage::__invoke
* @see domain/Rules/src/Http/Pages/RuleShowPage.php:38
* @route '/rules/{rule}'
*/
const RuleShowPageForm = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RuleShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Pages\RuleShowPage::__invoke
* @see domain/Rules/src/Http/Pages/RuleShowPage.php:38
* @route '/rules/{rule}'
*/
RuleShowPageForm.get = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RuleShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Pages\RuleShowPage::__invoke
* @see domain/Rules/src/Http/Pages/RuleShowPage.php:38
* @route '/rules/{rule}'
*/
RuleShowPageForm.head = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RuleShowPage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RuleShowPage.form = RuleShowPageForm

export default RuleShowPage