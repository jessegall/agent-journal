import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
import draft from './draft'
import runs from './runs'
/**
* @see \App\Http\Controllers\ReadProfileLanguageController::__invoke
* @see app/Http/Controllers/ReadProfileLanguageController.php:16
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
* @see \App\Http\Controllers\ReadProfileLanguageController::__invoke
* @see app/Http/Controllers/ReadProfileLanguageController.php:16
* @route '/profiles/language'
*/
language.url = (options?: RouteQueryOptions) => {
    return language.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\ReadProfileLanguageController::__invoke
* @see app/Http/Controllers/ReadProfileLanguageController.php:16
* @route '/profiles/language'
*/
language.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: language.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ReadProfileLanguageController::__invoke
* @see app/Http/Controllers/ReadProfileLanguageController.php:16
* @route '/profiles/language'
*/
const languageForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: language.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\ReadProfileLanguageController::__invoke
* @see app/Http/Controllers/ReadProfileLanguageController.php:16
* @route '/profiles/language'
*/
languageForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: language.url(options),
    method: 'post',
})

language.form = languageForm

/**
* @see \App\Http\Controllers\ProfileScriptController::__invoke
* @see app/Http/Controllers/ProfileScriptController.php:20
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
* @see \App\Http\Controllers\ProfileScriptController::__invoke
* @see app/Http/Controllers/ProfileScriptController.php:20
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
* @see \App\Http\Controllers\ProfileScriptController::__invoke
* @see app/Http/Controllers/ProfileScriptController.php:20
* @route '/scripts/{profile}'
*/
profileScript.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: profileScript.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ProfileScriptController::__invoke
* @see app/Http/Controllers/ProfileScriptController.php:20
* @route '/scripts/{profile}'
*/
profileScript.head = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: profileScript.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\ProfileScriptController::__invoke
* @see app/Http/Controllers/ProfileScriptController.php:20
* @route '/scripts/{profile}'
*/
const profileScriptForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: profileScript.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ProfileScriptController::__invoke
* @see app/Http/Controllers/ProfileScriptController.php:20
* @route '/scripts/{profile}'
*/
profileScriptForm.get = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: profileScript.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\ProfileScriptController::__invoke
* @see app/Http/Controllers/ProfileScriptController.php:20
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
* @see \App\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see app/Http/Controllers/Pages/CheckDraftPageController.php:25
* @route '/scripts/{profile}/draft/check'
*/
export const checkDraft = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: checkDraft.url(args, options),
    method: 'post',
})

checkDraft.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/draft/check',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see app/Http/Controllers/Pages/CheckDraftPageController.php:25
* @route '/scripts/{profile}/draft/check'
*/
checkDraft.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return checkDraft.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see app/Http/Controllers/Pages/CheckDraftPageController.php:25
* @route '/scripts/{profile}/draft/check'
*/
checkDraft.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: checkDraft.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see app/Http/Controllers/Pages/CheckDraftPageController.php:25
* @route '/scripts/{profile}/draft/check'
*/
const checkDraftForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: checkDraft.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Pages\CheckDraftPageController::__invoke
* @see app/Http/Controllers/Pages/CheckDraftPageController.php:25
* @route '/scripts/{profile}/draft/check'
*/
checkDraftForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: checkDraft.url(args, options),
    method: 'post',
})

checkDraft.form = checkDraftForm

/**
* @see \App\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see app/Http/Controllers/Pages/SaveDraftPageController.php:27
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
* @see \App\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see app/Http/Controllers/Pages/SaveDraftPageController.php:27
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
* @see \App\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see app/Http/Controllers/Pages/SaveDraftPageController.php:27
* @route '/scripts/{profile}/draft/save'
*/
saveDraft.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveDraft.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see app/Http/Controllers/Pages/SaveDraftPageController.php:27
* @route '/scripts/{profile}/draft/save'
*/
const saveDraftForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveDraft.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Pages\SaveDraftPageController::__invoke
* @see app/Http/Controllers/Pages/SaveDraftPageController.php:27
* @route '/scripts/{profile}/draft/save'
*/
saveDraftForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveDraft.url(args, options),
    method: 'post',
})

saveDraft.form = saveDraftForm

const scripts = {
    draft: Object.assign(draft, draft),
    language: Object.assign(language, language),
    runs: Object.assign(runs, runs),
    profileScript: Object.assign(profileScript, profileScript),
    checkDraft: Object.assign(checkDraft, checkDraft),
    saveDraft: Object.assign(saveDraft, saveDraft),
}

export default scripts