<?php

namespace App\Http\Controllers;

use App\Enum\MediaTypeName;
use App\Models\Media;
use App\Queries\Media\BacklogQuery;
use App\Queries\Media\InProgressQuery;
use App\Queries\Media\LogbookQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MediaIndexController extends Controller
{
    /**
     * Renders the public media page for the requested list.
     * Redirects to a clean URL when the list is unknown or a filter is empty.
     */
    public function __invoke(Request $request): View|RedirectResponse
    {
        $list = $request->input('list') ?? 'finished';
        $year = $request->input('year') ?? '';
        $type = $request->input('type') ?? '';
        $shortlistedOnly = $list === 'backlog' && $request->boolean('shortlisted');

        $validLists = ['finished', 'backlog', 'in-progress'];
        $listIsInvalid = ! in_array($list, $validLists);

        // Redirect to clean URL if list is invalid or there are empty query params
        if ($listIsInvalid || ($request->has('year') && $year === '') || ($request->has('type') && $type === '')) {
            $cleanList = $listIsInvalid ? 'finished' : $list;
            $params = array_filter(['list' => $cleanList, 'year' => $year, 'type' => $type, 'shortlisted' => $shortlistedOnly ? '1' : '']);
            if ($cleanList === 'finished') {
                unset($params['list']);
            }

            return redirect()->route('media.index', $params);
        }

        $disableFilters = $list === 'in-progress';

        return view('media.index', [
            'items' => $this->query($list, $year, $type, $shortlistedOnly),
            'years' => $this->years(),
            'mediaTypes' => $this->mediaTypes(),
            'list' => $list,
            'year' => $year,
            'type' => $type,
            'shortlistedOnly' => $shortlistedOnly,
            'disableFilters' => $disableFilters,
            'canViewMedia' => Gate::allows('viewAny', Media::class),
            'canAdministrate' => Gate::allows('administrate'),
            'canSeeNote' => Gate::allows('seeNote', Media::class),
        ]);
    }

    private function mediaTypes(): array
    {
        return MediaTypeName::cases();
    }

    private function years(): array
    {
        return (new LogbookQuery)->years();
    }

    private function getYear(string $year): ?int
    {
        return $year ? (int) $year : null;
    }

    private function getType(string $type): ?MediaTypeName
    {
        return $type ? MediaTypeName::from($type) : null;
    }

    private function query(string $list, string $year, string $type, bool $shortlistedOnly): Collection
    {
        return match ($list) {
            'backlog' => (new BacklogQuery($this->getYear($year), $this->getType($type), $shortlistedOnly))->execute(),
            'in-progress' => (new InProgressQuery)->execute(),
            default => (new LogbookQuery($this->getYear($year), $this->getType($type)))->execute(),
        };
    }
}
