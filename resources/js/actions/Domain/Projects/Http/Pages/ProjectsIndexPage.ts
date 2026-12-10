import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Pages\ProjectsIndexPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectsIndexPage.php:38
* @route '/projects'
*/
const ProjectsIndexPage = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ProjectsIndexPage.url(options),
    method: 'get',
})

ProjectsIndexPage.definition = {
    methods: ["get","head"],
    url: '/projects',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Projects\Http\Pages\ProjectsIndexPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectsIndexPage.php:38
* @route '/projects'
*/
ProjectsIndexPage.url = (options?: RouteQueryOptions) => {
    return ProjectsIndexPage.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Pages\ProjectsIndexPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectsIndexPage.php:38
* @route '/projects'
*/
ProjectsIndexPage.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ProjectsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Pages\ProjectsIndexPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectsIndexPage.php:38
* @route '/projects'
*/
ProjectsIndexPage.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ProjectsIndexPage.url(options),
    method: 'head',
})

/**
* @see \Domain\Projects\Http\Pages\ProjectsIndexPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectsIndexPage.php:38
* @route '/projects'
*/
const ProjectsIndexPageForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProjectsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Pages\ProjectsIndexPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectsIndexPage.php:38
* @route '/projects'
*/
ProjectsIndexPageForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProjectsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Pages\ProjectsIndexPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectsIndexPage.php:38
* @route '/projects'
*/
ProjectsIndexPageForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProjectsIndexPage.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ProjectsIndexPage.form = ProjectsIndexPageForm

export default ProjectsIndexPage