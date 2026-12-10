import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Plans\Http\Pages\PlansIndexPage::__invoke
* @see domain/Plans/src/Http/Pages/PlansIndexPage.php:38
* @route '/plans'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/plans',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Pages\PlansIndexPage::__invoke
* @see domain/Plans/src/Http/Pages/PlansIndexPage.php:38
* @route '/plans'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Pages\PlansIndexPage::__invoke
* @see domain/Plans/src/Http/Pages/PlansIndexPage.php:38
* @route '/plans'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Pages\PlansIndexPage::__invoke
* @see domain/Plans/src/Http/Pages/PlansIndexPage.php:38
* @route '/plans'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Pages\PlansIndexPage::__invoke
* @see domain/Plans/src/Http/Pages/PlansIndexPage.php:38
* @route '/plans'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Pages\PlansIndexPage::__invoke
* @see domain/Plans/src/Http/Pages/PlansIndexPage.php:38
* @route '/plans'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Pages\PlansIndexPage::__invoke
* @see domain/Plans/src/Http/Pages/PlansIndexPage.php:38
* @route '/plans'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \Domain\Plans\Http\Pages\PlanShowPage::__invoke
* @see domain/Plans/src/Http/Pages/PlanShowPage.php:38
* @route '/plans/{plan}'
*/
export const show = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/plans/{plan}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Pages\PlanShowPage::__invoke
* @see domain/Plans/src/Http/Pages/PlanShowPage.php:38
* @route '/plans/{plan}'
*/
show.url = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return show.definition.url
            .replace('{plan}', parsedArgs.plan.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Pages\PlanShowPage::__invoke
* @see domain/Plans/src/Http/Pages/PlanShowPage.php:38
* @route '/plans/{plan}'
*/
show.get = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Pages\PlanShowPage::__invoke
* @see domain/Plans/src/Http/Pages/PlanShowPage.php:38
* @route '/plans/{plan}'
*/
show.head = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Pages\PlanShowPage::__invoke
* @see domain/Plans/src/Http/Pages/PlanShowPage.php:38
* @route '/plans/{plan}'
*/
const showForm = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Pages\PlanShowPage::__invoke
* @see domain/Plans/src/Http/Pages/PlanShowPage.php:38
* @route '/plans/{plan}'
*/
showForm.get = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Pages\PlanShowPage::__invoke
* @see domain/Plans/src/Http/Pages/PlanShowPage.php:38
* @route '/plans/{plan}'
*/
showForm.head = (args: { plan: string | number } | [plan: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

const plans = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
}

export default plans