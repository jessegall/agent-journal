import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Plans\Http\Pages\PlansIndexPage::__invoke
* @see domain/Plans/src/Http/Pages/PlansIndexPage.php:30
* @route '/plans'
*/
const PlansIndexPage = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PlansIndexPage.url(options),
    method: 'get',
})

PlansIndexPage.definition = {
    methods: ["get","head"],
    url: '/plans',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Plans\Http\Pages\PlansIndexPage::__invoke
* @see domain/Plans/src/Http/Pages/PlansIndexPage.php:30
* @route '/plans'
*/
PlansIndexPage.url = (options?: RouteQueryOptions) => {
    return PlansIndexPage.definition.url + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Pages\PlansIndexPage::__invoke
* @see domain/Plans/src/Http/Pages/PlansIndexPage.php:30
* @route '/plans'
*/
PlansIndexPage.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: PlansIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Pages\PlansIndexPage::__invoke
* @see domain/Plans/src/Http/Pages/PlansIndexPage.php:30
* @route '/plans'
*/
PlansIndexPage.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: PlansIndexPage.url(options),
    method: 'head',
})

/**
* @see \Domain\Plans\Http\Pages\PlansIndexPage::__invoke
* @see domain/Plans/src/Http/Pages/PlansIndexPage.php:30
* @route '/plans'
*/
const PlansIndexPageForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Pages\PlansIndexPage::__invoke
* @see domain/Plans/src/Http/Pages/PlansIndexPage.php:30
* @route '/plans'
*/
PlansIndexPageForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Plans\Http\Pages\PlansIndexPage::__invoke
* @see domain/Plans/src/Http/Pages/PlansIndexPage.php:30
* @route '/plans'
*/
PlansIndexPageForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: PlansIndexPage.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

PlansIndexPage.form = PlansIndexPageForm

export default PlansIndexPage