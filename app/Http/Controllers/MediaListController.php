<?php

namespace App\Http\Controllers;

use App\Enum\MediaEventTypeName;
use App\Enum\MediaTypeName;
use App\Models\Media;
use App\Queries\Media\BacklogQuery;
use App\Queries\Media\LogbookQuery;
use App\Queries\Media\StatusListQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The public Media Log: one page per tracking status, each filterable by media type.
 */
class MediaListController extends Controller
{
    /**
     * The Media Log used to be one page that picked its list with `?list=`; old links still carry it.
     */
    private const LEGACY_LIST_ROUTES = [
        'backlog' => 'media.backlog',
        'in-progress' => 'media.in-progress',
    ];

    public const PAGES = [
        'media.index' => 'Finished',
        'media.in-progress' => 'In progress',
        'media.backlog' => 'Backlog',
        'media.abandoned' => 'Abandoned',
    ];

    private const PAGE_FILTERS = [
        'media.index' => ['year', 'type'],
        'media.in-progress' => ['type'],
        'media.backlog' => ['type', 'shortlisted'],
        'media.abandoned' => ['type'],
    ];

    /**
     * Show what David has finished, newest first, filterable by year and type.
     */
    public function finished(Request $request): View|RedirectResponse
    {
        if ($request->has('list')) {
            return $this->redirectFromLegacyListLink($request);
        }

        if ($redirect = $this->redirectWithoutEmptyFilters($request, 'media.index')) {
            return $redirect;
        }

        $year = $request->integer('year') ?: null;
        $type = $this->type($request);

        return $this->page('media.finished', (new LogbookQuery($year, $type))->execute(), [
            'years' => (new LogbookQuery)->years(),
            'year' => $year,
            'type' => $type,
        ]);
    }

    /**
     * Show what David has started and not yet finished or abandoned, most recently started first.
     */
    public function inProgress(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectWithoutEmptyFilters($request, 'media.in-progress')) {
            return $redirect;
        }

        $type = $this->type($request);

        return $this->page('media.in-progress', (new StatusListQuery(MediaEventTypeName::STARTED, $type))->execute(), ['type' => $type]);
    }

    /**
     * Show what David has logged but not started, most recently added first, or only his shortlist, most recently shortlisted first.
     */
    public function backlog(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectWithoutEmptyFilters($request, 'media.backlog')) {
            return $redirect;
        }

        $type = $this->type($request);
        $shortlistedOnly = $request->boolean('shortlisted');

        return $this->page('media.backlog', (new BacklogQuery(type: $type, shortlistedOnly: $shortlistedOnly))->execute(), [
            'type' => $type,
            'shortlistedOnly' => $shortlistedOnly,
        ]);
    }

    /**
     * Show what David started and set aside, most recently abandoned first.
     */
    public function abandoned(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectWithoutEmptyFilters($request, 'media.abandoned')) {
            return $redirect;
        }

        $type = $this->type($request);

        return $this->page('media.abandoned', (new StatusListQuery(MediaEventTypeName::ABANDONED, $type))->execute(), ['type' => $type]);
    }

    private function redirectFromLegacyListLink(Request $request): RedirectResponse
    {
        $list = $request->query('list');
        $route = is_string($list) ? (self::LEGACY_LIST_ROUTES[$list] ?? 'media.index') : 'media.index';

        return redirect()->route($route, $this->filledFilters($request, self::PAGE_FILTERS[$route]), 301);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function page(string $view, Collection $items, array $data): View
    {
        return view($view, [
            ...$data,
            'items' => $items,
            'canViewMedia' => Gate::allows('viewAny', Media::class),
            'canAdministrate' => Gate::allows('administrate'),
            'canSeeNote' => Gate::allows('seeNote', Media::class),
        ]);
    }

    private function type(Request $request): ?MediaTypeName
    {
        $type = $request->query('type');

        return is_string($type) ? MediaTypeName::tryFrom($type) : null;
    }

    private function redirectWithoutEmptyFilters(Request $request, string $route): ?RedirectResponse
    {
        $filters = self::PAGE_FILTERS[$route];
        $hasEmptyFilter = collect($filters)->contains(fn (string $filter): bool => $request->has($filter) && ! $request->filled($filter));

        return $hasEmptyFilter ? redirect()->route($route, $this->filledFilters($request, $filters)) : null;
    }

    /**
     * @param  string[]  $filters
     * @return array<string, string>
     */
    private function filledFilters(Request $request, array $filters): array
    {
        return array_filter($request->only($filters), fn ($value): bool => is_string($value) && $value !== '');
    }
}
