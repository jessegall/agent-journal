import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Rules\Http\Pages\RulesIndexPage::__invoke
* @see domain/Rules/src/Http/Pages/RulesIndexPage.php:30
* @route '/rules'
*/
const RulesIndexPage = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RulesIndexPage.url(options),
    method: 'get',
})

RulesIndexPage.definition = {
    methods: ["get","head"],
    url: '/rules',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Rules\Http\Pages\RulesIndexPage::__invoke
* @see domain/Rules/src/Http/Pages/RulesIndexPage.php:30
* @route '/rules'
*/
RulesIndexPage.url = (options?: RouteQueryOptions) => {
    return RulesIndexPage.definition.url + queryParams(options)
}

/**
* @see \Domain\Rules\Http\Pages\RulesIndexPage::__invoke
* @see domain/Rules/src/Http/Pages/RulesIndexPage.php:30
* @route '/rules'
*/
RulesIndexPage.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RulesIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Pages\RulesIndexPage::__invoke
* @see domain/Rules/src/Http/Pages/RulesIndexPage.php:30
* @route '/rules'
*/
RulesIndexPage.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RulesIndexPage.url(options),
    method: 'head',
})

/**
* @see \Domain\Rules\Http\Pages\RulesIndexPage::__invoke
* @see domain/Rules/src/Http/Pages/RulesIndexPage.php:30
* @route '/rules'
*/
const RulesIndexPageForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RulesIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Pages\RulesIndexPage::__invoke
* @see domain/Rules/src/Http/Pages/RulesIndexPage.php:30
* @route '/rules'
*/
RulesIndexPageForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RulesIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Pages\RulesIndexPage::__invoke
* @see domain/Rules/src/Http/Pages/RulesIndexPage.php:30
* @route '/rules'
*/
RulesIndexPageForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RulesIndexPage.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RulesIndexPage.form = RulesIndexPageForm

export default RulesIndexPage