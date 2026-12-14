<?php

namespace App\Http\Controllers;

use App\Enum\MediaTypeName;
use App\Models\Media;
use App\Queries\Media\AbandonedQuery;
use App\Queries\Media\BacklogQuery;
use App\Queries\Media\InProgressQuery;
use App\Queries\Media\LogbookQuery;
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

    /**
     * Show what David has finished, newest first, filterable by year and type.
     */
    public function finished(Request $request): View|RedirectResponse
    {
        if ($request->has('list')) {
            return $this->redirectFromLegacyListLink($request);
        }

        if ($redirect = $this->redirectWithoutEmptyFilters($request, 'media.index', ['year', 'type'])) {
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
        if ($redirect = $this->redirectWithoutEmptyFilters($request, 'media.in-progress', ['type'])) {
            return $redirect;
        }

        $type = $this->type($request);

        return $this->page('media.in-progress', (new InProgressQuery($type))->execute(), ['type' => $type]);
    }

    /**
     * Show what David has logged but not started, most recently added first.
     */
    public function backlog(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectWithoutEmptyFilters($request, 'media.backlog', ['type'])) {
            return $redirect;
        }

        $type = $this->type($request);

        return $this->page('media.backlog', (new BacklogQuery(type: $type))->execute(), ['type' => $type]);
    }

    /**
     * Show what David started and set aside, most recently abandoned first.
     */
    public function abandoned(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectWithoutEmptyFilters($request, 'media.abandoned', ['type'])) {
            return $redirect;
        }

        $type = $this->type($request);

        return $this->page('media.abandoned', (new AbandonedQuery($type))->execute(), ['type' => $type]);
    }

    private function redirectFromLegacyListLink(Request $request): RedirectResponse
    {
        $route = self::LEGACY_LIST_ROUTES[$request->input('list')] ?? 'media.index';
        $filtersTheTargetPageOffers = $route === 'media.index' ? ['year', 'type'] : ['type'];

        return redirect()->route($route, $this->filledFilters($request, $filtersTheTargetPageOffers));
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
        return MediaTypeName::tryFrom((string) $request->input('type'));
    }

    /**
     * @param  string[]  $filters
     */
    private function redirectWithoutEmptyFilters(Request $request, string $route, array $filters): ?RedirectResponse
    {
        // ConvertEmptyStringsToNull turns the "All" option's `?type=` into null.
        $hasEmptyFilter = collect($filters)->contains(fn (string $filter): bool => $request->has($filter) && $request->input($filter) === null);

        return $hasEmptyFilter ? redirect()->route($route, $this->filledFilters($request, $filters)) : null;
    }

    /**
     * @param  string[]  $filters
     * @return array<string, string>
     */
    private function filledFilters(Request $request, array $filters): array
    {
        return array_filter($request->only($filters), fn ($value): bool => $value !== null && $value !== '');
    }
}
