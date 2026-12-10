import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Skills\Http\Pages\SkillsIndexPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillsIndexPage.php:38
* @route '/skills'
*/
const SkillsIndexPage = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SkillsIndexPage.url(options),
    method: 'get',
})

SkillsIndexPage.definition = {
    methods: ["get","head"],
    url: '/skills',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Skills\Http\Pages\SkillsIndexPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillsIndexPage.php:38
* @route '/skills'
*/
SkillsIndexPage.url = (options?: RouteQueryOptions) => {
    return SkillsIndexPage.definition.url + queryParams(options)
}

/**
* @see \Domain\Skills\Http\Pages\SkillsIndexPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillsIndexPage.php:38
* @route '/skills'
*/
SkillsIndexPage.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SkillsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Skills\Http\Pages\SkillsIndexPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillsIndexPage.php:38
* @route '/skills'
*/
SkillsIndexPage.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SkillsIndexPage.url(options),
    method: 'head',
})

/**
* @see \Domain\Skills\Http\Pages\SkillsIndexPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillsIndexPage.php:38
* @route '/skills'
*/
const SkillsIndexPageForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SkillsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Skills\Http\Pages\SkillsIndexPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillsIndexPage.php:38
* @route '/skills'
*/
SkillsIndexPageForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SkillsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Skills\Http\Pages\SkillsIndexPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillsIndexPage.php:38
* @route '/skills'
*/
SkillsIndexPageForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SkillsIndexPage.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SkillsIndexPage.form = SkillsIndexPageForm

export default SkillsIndexPage