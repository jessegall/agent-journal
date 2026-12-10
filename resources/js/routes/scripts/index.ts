import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
import runs from './runs'
import draft from './draft'
/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::templates
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:16
* @route '/scripts'
*/
export const templates = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: templates.url(options),
    method: 'get',
})

templates.definition = {
    methods: ["get","head"],
    url: '/scripts',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::templates
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:16
* @route '/scripts'
*/
templates.url = (options?: RouteQueryOptions) => {
    return templates.definition.url + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::templates
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:16
* @route '/scripts'
*/
templates.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: templates.url(options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::templates
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:16
* @route '/scripts'
*/
templates.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: templates.url(options),
    method: 'head',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::templates
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:16
* @route '/scripts'
*/
const templatesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: templates.url(options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::templates
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:16
* @route '/scripts'
*/
templatesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: templates.url(options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::templates
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:16
* @route '/scripts'
*/
templatesForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: templates.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

templates.form = templatesForm

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::examples
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:16
* @route '/scripts/examples'
*/
export const examples = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: examples.url(options),
    method: 'get',
})

examples.definition = {
    methods: ["get","head"],
    url: '/scripts/examples',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::examples
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:16
* @route '/scripts/examples'
*/
examples.url = (options?: RouteQueryOptions) => {
    return examples.definition.url + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::examples
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:16
* @route '/scripts/examples'
*/
examples.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: examples.url(options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::examples
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:16
* @route '/scripts/examples'
*/
examples.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: examples.url(options),
    method: 'head',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::examples
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:16
* @route '/scripts/examples'
*/
const examplesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: examples.url(options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::examples
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:16
* @route '/scripts/examples'
*/
examplesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: examples.url(options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::examples
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:16
* @route '/scripts/examples'
*/
examplesForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: examples.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

examples.form = examplesForm

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::example
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:26
* @route '/scripts/examples/{example}'
*/
export const example = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: example.url(args, options),
    method: 'get',
})

example.definition = {
    methods: ["get","head"],
    url: '/scripts/examples/{example}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::example
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:26
* @route '/scripts/examples/{example}'
*/
example.url = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { example: args }
    }

    if (Array.isArray(args)) {
        args = {
            example: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        example: args.example,
    }

    return example.definition.url
            .replace('{example}', parsedArgs.example.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::example
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:26
* @route '/scripts/examples/{example}'
*/
example.get = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: example.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::example
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:26
* @route '/scripts/examples/{example}'
*/
example.head = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: example.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::example
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:26
* @route '/scripts/examples/{example}'
*/
const exampleForm = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: example.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::example
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:26
* @route '/scripts/examples/{example}'
*/
exampleForm.get = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: example.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::example
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:26
* @route '/scripts/examples/{example}'
*/
exampleForm.head = (args: { example: string | number } | [example: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: example.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

example.form = exampleForm

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::template
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:21
* @route '/scripts/templates/{template}'
*/
export const template = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: template.url(args, options),
    method: 'get',
})

template.definition = {
    methods: ["get","head"],
    url: '/scripts/templates/{template}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::template
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:21
* @route '/scripts/templates/{template}'
*/
template.url = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { template: args }
    }

    if (Array.isArray(args)) {
        args = {
            template: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        template: args.template,
    }

    return template.definition.url
            .replace('{template}', parsedArgs.template.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::template
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:21
* @route '/scripts/templates/{template}'
*/
template.get = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: template.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::template
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:21
* @route '/scripts/templates/{template}'
*/
template.head = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: template.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::template
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:21
* @route '/scripts/templates/{template}'
*/
const templateForm = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: template.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::template
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:21
* @route '/scripts/templates/{template}'
*/
templateForm.get = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: template.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\ScriptTemplatesController::template
* @see domain/Scripts/src/Http/Controllers/Pages/ScriptTemplatesController.php:21
* @route '/scripts/templates/{template}'
*/
templateForm.head = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: template.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

template.form = templateForm

/**
* @see \Domain\Scripts\Http\Controllers\Pages\SaveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/SaveScriptTemplateController.php:17
* @route '/scripts/templates'
*/
export const saveTemplate = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveTemplate.url(options),
    method: 'post',
})

saveTemplate.definition = {
    methods: ["post"],
    url: '/scripts/templates',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\Pages\SaveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/SaveScriptTemplateController.php:17
* @route '/scripts/templates'
*/
saveTemplate.url = (options?: RouteQueryOptions) => {
    return saveTemplate.definition.url + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\Pages\SaveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/SaveScriptTemplateController.php:17
* @route '/scripts/templates'
*/
saveTemplate.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveTemplate.url(options),
    method: 'post',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\SaveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/SaveScriptTemplateController.php:17
* @route '/scripts/templates'
*/
const saveTemplateForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveTemplate.url(options),
    method: 'post',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\SaveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/SaveScriptTemplateController.php:17
* @route '/scripts/templates'
*/
saveTemplateForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveTemplate.url(options),
    method: 'post',
})

saveTemplate.form = saveTemplateForm

/**
* @see \Domain\Scripts\Http\Controllers\Pages\RenameScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RenameScriptTemplateController.php:19
* @route '/scripts/templates/{template}/rename'
*/
export const renameTemplate = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: renameTemplate.url(args, options),
    method: 'post',
})

renameTemplate.definition = {
    methods: ["post"],
    url: '/scripts/templates/{template}/rename',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\Pages\RenameScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RenameScriptTemplateController.php:19
* @route '/scripts/templates/{template}/rename'
*/
renameTemplate.url = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { template: args }
    }

    if (Array.isArray(args)) {
        args = {
            template: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        template: args.template,
    }

    return renameTemplate.definition.url
            .replace('{template}', parsedArgs.template.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\Pages\RenameScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RenameScriptTemplateController.php:19
* @route '/scripts/templates/{template}/rename'
*/
renameTemplate.post = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: renameTemplate.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\RenameScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RenameScriptTemplateController.php:19
* @route '/scripts/templates/{template}/rename'
*/
const renameTemplateForm = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: renameTemplate.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\RenameScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RenameScriptTemplateController.php:19
* @route '/scripts/templates/{template}/rename'
*/
renameTemplateForm.post = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: renameTemplate.url(args, options),
    method: 'post',
})

renameTemplate.form = renameTemplateForm

/**
* @see \Domain\Scripts\Http\Controllers\Pages\RemoveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RemoveScriptTemplateController.php:18
* @route '/scripts/templates/{template}'
*/
export const removeTemplate = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: removeTemplate.url(args, options),
    method: 'delete',
})

removeTemplate.definition = {
    methods: ["delete"],
    url: '/scripts/templates/{template}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \Domain\Scripts\Http\Controllers\Pages\RemoveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RemoveScriptTemplateController.php:18
* @route '/scripts/templates/{template}'
*/
removeTemplate.url = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { template: args }
    }

    if (Array.isArray(args)) {
        args = {
            template: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        template: args.template,
    }

    return removeTemplate.definition.url
            .replace('{template}', parsedArgs.template.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\Pages\RemoveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RemoveScriptTemplateController.php:18
* @route '/scripts/templates/{template}'
*/
removeTemplate.delete = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: removeTemplate.url(args, options),
    method: 'delete',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\RemoveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RemoveScriptTemplateController.php:18
* @route '/scripts/templates/{template}'
*/
const removeTemplateForm = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: removeTemplate.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\RemoveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RemoveScriptTemplateController.php:18
* @route '/scripts/templates/{template}'
*/
removeTemplateForm.delete = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: removeTemplate.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

removeTemplate.form = removeTemplateForm

/**
* @see \Domain\Profiles\Http\Controllers\Pages\LoadScriptTemplateController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/LoadScriptTemplateController.php:18
* @route '/scripts/{profile}/draft/template'
*/
export const loadTemplate = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: loadTemplate.url(args, options),
    method: 'post',
})

loadTemplate.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/draft/template',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Pages\LoadScriptTemplateController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/LoadScriptTemplateController.php:18
* @route '/scripts/{profile}/draft/template'
*/
loadTemplate.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { profile: args }
    }

    if (Array.isArray(args)) {
        args = {
            profile: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
    }

    return loadTemplate.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Pages\LoadScriptTemplateController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/LoadScriptTemplateController.php:18
* @route '/scripts/{profile}/draft/template'
*/
loadTemplate.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: loadTemplate.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\LoadScriptTemplateController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/LoadScriptTemplateController.php:18
* @route '/scripts/{profile}/draft/template'
*/
const loadTemplateForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: loadTemplate.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\LoadScriptTemplateController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/LoadScriptTemplateController.php:18
* @route '/scripts/{profile}/draft/template'
*/
loadTemplateForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: loadTemplate.url(args, options),
    method: 'post',
})

loadTemplate.form = loadTemplateForm

/**
* @see \Domain\Profiles\Http\Controllers\ProfileScriptController::__invoke
* @see domain/Profiles/src/Http/Controllers/ProfileScriptController.php:16
* @route '/scripts/{profile}'
*/
export const profileScript = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: profileScript.url(args, options),
    method: 'get',
})

profileScript.definition = {
    methods: ["get","head"],
    url: '/scripts/{profile}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Profiles\Http\Controllers\ProfileScriptController::__invoke
* @see domain/Profiles/src/Http/Controllers/ProfileScriptController.php:16
* @route '/scripts/{profile}'
*/
profileScript.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { profile: args }
    }

    if (Array.isArray(args)) {
        args = {
            profile: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
    }

    return profileScript.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\ProfileScriptController::__invoke
* @see domain/Profiles/src/Http/Controllers/ProfileScriptController.php:16
* @route '/scripts/{profile}'
*/
profileScript.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: profileScript.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfileScriptController::__invoke
* @see domain/Profiles/src/Http/Controllers/ProfileScriptController.php:16
* @route '/scripts/{profile}'
*/
profileScript.head = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: profileScript.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfileScriptController::__invoke
* @see domain/Profiles/src/Http/Controllers/ProfileScriptController.php:16
* @route '/scripts/{profile}'
*/
const profileScriptForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: profileScript.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfileScriptController::__invoke
* @see domain/Profiles/src/Http/Controllers/ProfileScriptController.php:16
* @route '/scripts/{profile}'
*/
profileScriptForm.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: profileScript.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Profiles\Http\Controllers\ProfileScriptController::__invoke
* @see domain/Profiles/src/Http/Controllers/ProfileScriptController.php:16
* @route '/scripts/{profile}'
*/
profileScriptForm.head = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: profileScript.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

profileScript.form = profileScriptForm

/**
* @see \Domain\Profiles\Http\Controllers\Pages\ValidateDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ValidateDraftPageController.php:24
* @route '/scripts/{profile}/draft/validate'
*/
export const validateDraft = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: validateDraft.url(args, options),
    method: 'post',
})

validateDraft.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/draft/validate',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Pages\ValidateDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ValidateDraftPageController.php:24
* @route '/scripts/{profile}/draft/validate'
*/
validateDraft.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { profile: args }
    }

    if (Array.isArray(args)) {
        args = {
            profile: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
    }

    return validateDraft.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Pages\ValidateDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ValidateDraftPageController.php:24
* @route '/scripts/{profile}/draft/validate'
*/
validateDraft.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: validateDraft.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\ValidateDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ValidateDraftPageController.php:24
* @route '/scripts/{profile}/draft/validate'
*/
const validateDraftForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: validateDraft.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\ValidateDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/ValidateDraftPageController.php:24
* @route '/scripts/{profile}/draft/validate'
*/
validateDraftForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: validateDraft.url(args, options),
    method: 'post',
})

validateDraft.form = validateDraftForm

/**
* @see \Domain\Profiles\Http\Controllers\Pages\EditDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/EditDraftPageController.php:18
* @route '/scripts/{profile}/draft/edit'
*/
export const editDraft = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: editDraft.url(args, options),
    method: 'post',
})

editDraft.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/draft/edit',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Pages\EditDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/EditDraftPageController.php:18
* @route '/scripts/{profile}/draft/edit'
*/
editDraft.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { profile: args }
    }

    if (Array.isArray(args)) {
        args = {
            profile: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
    }

    return editDraft.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Pages\EditDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/EditDraftPageController.php:18
* @route '/scripts/{profile}/draft/edit'
*/
editDraft.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: editDraft.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\EditDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/EditDraftPageController.php:18
* @route '/scripts/{profile}/draft/edit'
*/
const editDraftForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: editDraft.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\EditDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/EditDraftPageController.php:18
* @route '/scripts/{profile}/draft/edit'
*/
editDraftForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: editDraft.url(args, options),
    method: 'post',
})

editDraft.form = editDraftForm

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveScriptRevisionPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveScriptRevisionPageController.php:18
* @route '/scripts/{profile}/draft/publish'
*/
export const saveRevision = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveRevision.url(args, options),
    method: 'post',
})

saveRevision.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/draft/publish',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveScriptRevisionPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveScriptRevisionPageController.php:18
* @route '/scripts/{profile}/draft/publish'
*/
saveRevision.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { profile: args }
    }

    if (Array.isArray(args)) {
        args = {
            profile: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
    }

    return saveRevision.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveScriptRevisionPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveScriptRevisionPageController.php:18
* @route '/scripts/{profile}/draft/publish'
*/
saveRevision.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveRevision.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveScriptRevisionPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveScriptRevisionPageController.php:18
* @route '/scripts/{profile}/draft/publish'
*/
const saveRevisionForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveRevision.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveScriptRevisionPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveScriptRevisionPageController.php:18
* @route '/scripts/{profile}/draft/publish'
*/
saveRevisionForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveRevision.url(args, options),
    method: 'post',
})

saveRevision.form = saveRevisionForm

/**
* @see \Domain\Profiles\Http\Controllers\Pages\RunScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/RunScriptTestController.php:18
* @route '/scripts/{profile}/draft/test'
*/
export const testDraft = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: testDraft.url(args, options),
    method: 'post',
})

testDraft.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/draft/test',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Pages\RunScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/RunScriptTestController.php:18
* @route '/scripts/{profile}/draft/test'
*/
testDraft.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { profile: args }
    }

    if (Array.isArray(args)) {
        args = {
            profile: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
    }

    return testDraft.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Pages\RunScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/RunScriptTestController.php:18
* @route '/scripts/{profile}/draft/test'
*/
testDraft.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: testDraft.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\RunScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/RunScriptTestController.php:18
* @route '/scripts/{profile}/draft/test'
*/
const testDraftForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: testDraft.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\RunScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/RunScriptTestController.php:18
* @route '/scripts/{profile}/draft/test'
*/
testDraftForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: testDraft.url(args, options),
    method: 'post',
})

testDraft.form = testDraftForm

/**
* @see \Domain\Profiles\Http\Controllers\Pages\CancelScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/CancelScriptTestController.php:17
* @route '/scripts/{profile}/runs/{run}/cancel'
*/
export const cancelTest = (args: { profile: string | number, run: string | number } | [profile: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancelTest.url(args, options),
    method: 'post',
})

cancelTest.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/runs/{run}/cancel',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Pages\CancelScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/CancelScriptTestController.php:17
* @route '/scripts/{profile}/runs/{run}/cancel'
*/
cancelTest.url = (args: { profile: string | number, run: string | number } | [profile: string | number, run: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            profile: args[0],
            run: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
        run: args.run,
    }

    return cancelTest.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Pages\CancelScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/CancelScriptTestController.php:17
* @route '/scripts/{profile}/runs/{run}/cancel'
*/
cancelTest.post = (args: { profile: string | number, run: string | number } | [profile: string | number, run: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancelTest.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\CancelScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/CancelScriptTestController.php:17
* @route '/scripts/{profile}/runs/{run}/cancel'
*/
const cancelTestForm = (args: { profile: string | number, run: string | number } | [profile: string | number, run: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelTest.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\CancelScriptTestController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/CancelScriptTestController.php:17
* @route '/scripts/{profile}/runs/{run}/cancel'
*/
cancelTestForm.post = (args: { profile: string | number, run: string | number } | [profile: string | number, run: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancelTest.url(args, options),
    method: 'post',
})

cancelTest.form = cancelTestForm

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveDraftPageController.php:27
* @route '/scripts/{profile}/draft/save'
*/
export const saveDraft = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveDraft.url(args, options),
    method: 'post',
})

saveDraft.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/draft/save',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveDraftPageController.php:27
* @route '/scripts/{profile}/draft/save'
*/
saveDraft.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { profile: args }
    }

    if (Array.isArray(args)) {
        args = {
            profile: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
    }

    return saveDraft.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveDraftPageController.php:27
* @route '/scripts/{profile}/draft/save'
*/
saveDraft.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveDraft.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveDraftPageController.php:27
* @route '/scripts/{profile}/draft/save'
*/
const saveDraftForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveDraft.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see domain/Profiles/src/Http/Controllers/Pages/SaveDraftPageController.php:27
* @route '/scripts/{profile}/draft/save'
*/
saveDraftForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveDraft.url(args, options),
    method: 'post',
})

saveDraft.form = saveDraftForm

/**
* @see \Domain\Profiles\Http\Controllers\ReadProfileLanguageController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReadProfileLanguageController.php:16
* @route '/profiles/language'
*/
export const language = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: language.url(options),
    method: 'post',
})

language.definition = {
    methods: ["post"],
    url: '/profiles/language',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\ReadProfileLanguageController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReadProfileLanguageController.php:16
* @route '/profiles/language'
*/
language.url = (options?: RouteQueryOptions) => {
    return language.definition.url + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\ReadProfileLanguageController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReadProfileLanguageController.php:16
* @route '/profiles/language'
*/
language.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: language.url(options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\ReadProfileLanguageController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReadProfileLanguageController.php:16
* @route '/profiles/language'
*/
const languageForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: language.url(options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\ReadProfileLanguageController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReadProfileLanguageController.php:16
* @route '/profiles/language'
*/
languageForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: language.url(options),
    method: 'post',
})

language.form = languageForm

const scripts = {
    templates: Object.assign(templates, templates),
    examples: Object.assign(examples, examples),
    example: Object.assign(example, example),
    template: Object.assign(template, template),
    saveTemplate: Object.assign(saveTemplate, saveTemplate),
    renameTemplate: Object.assign(renameTemplate, renameTemplate),
    removeTemplate: Object.assign(removeTemplate, removeTemplate),
    runs: Object.assign(runs, runs),
    loadTemplate: Object.assign(loadTemplate, loadTemplate),
    profileScript: Object.assign(profileScript, profileScript),
    validateDraft: Object.assign(validateDraft, validateDraft),
    editDraft: Object.assign(editDraft, editDraft),
    saveRevision: Object.assign(saveRevision, saveRevision),
    testDraft: Object.assign(testDraft, testDraft),
    cancelTest: Object.assign(cancelTest, cancelTest),
    saveDraft: Object.assign(saveDraft, saveDraft),
    draft: Object.assign(draft, draft),
    language: Object.assign(language, language),
}

export default scripts