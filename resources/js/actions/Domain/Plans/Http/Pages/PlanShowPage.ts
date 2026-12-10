import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Plans\Http\Pages\PlanShowPage::__invoke
* @see domain/Plans/src/Http/Pages/PlanShowPage.php:30
* @route '/plans/{plan}'
*/
const PlanShowPage = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PlanShowPage.url(args, options),
    method: 'get',
})

PlanShowPage.definition = {
    methods: ["get","head"],
    url: '/plans/{plan}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Pages\PlanShowPage::__invoke
* @see domain/Plans/src/Http/Pages/PlanShowPage.php:30
* @route '/plans/{plan}'
*/
PlanShowPage.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { plan: args }
    }

    if (Array.isArray(args)) {
        args = {
            plan: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        plan: args.plan,
    }

    return PlanShowPage.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Pages\PlanShowPage::__invoke
* @see domain/Plans/src/Http/Pages/PlanShowPage.php:30
* @route '/plans/{plan}'
*/
PlanShowPage.get = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PlanShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Pages\PlanShowPage::__invoke
* @see domain/Plans/src/Http/Pages/PlanShowPage.php:30
* @route '/plans/{plan}'
*/
PlanShowPage.head = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: PlanShowPage.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Pages\PlanShowPage::__invoke
* @see domain/Plans/src/Http/Pages/PlanShowPage.php:30
* @route '/plans/{plan}'
*/
const PlanShowPageForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlanShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Pages\PlanShowPage::__invoke
* @see domain/Plans/src/Http/Pages/PlanShowPage.php:30
* @route '/plans/{plan}'
*/
PlanShowPageForm.get = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlanShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Pages\PlanShowPage::__invoke
* @see domain/Plans/src/Http/Pages/PlanShowPage.php:30
* @route '/plans/{plan}'
*/
PlanShowPageForm.head = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlanShowPage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

PlanShowPage.form = PlanShowPageForm

export default PlanShowPage