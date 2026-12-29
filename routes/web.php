<?php

use App\Http\Controllers\DebugController;
use App\Http\Controllers\EarlierMonthController;
use App\Http\Controllers\FileShareController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\MediaListController;
use App\Http\Controllers\MediaShortlistController;
use App\Http\Controllers\MemoriesController;
use App\Http\Controllers\MemoryEditorController;
use App\Http\Controllers\MemoryPhotoController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NotesIndexController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WordController;
// Above any /words/{word} route, which would otherwise take "practice" for a word.
use App\Models\Flashcard;
use App\Models\Month;
use App\Models\Word;
use Illuminate\Support\Facades\Route;
use Spatie\MarkdownResponse\Middleware\ProvideMarkdownResponse;

Route::feeds();

Route::get('/', function () {
    return view('welcome');
})->name('home')->middleware(ProvideMarkdownResponse::class);

Route::withHead(robots: 'noindex, nofollow')->group(function () {
    Route::get('/kitchen-sink', function () {
        return view('kitchen-sink');
    })->name('kitchen-sink')->withHead(
        title: 'Kitchen Sink',
        description: 'Component showcase page',
    );

    Route::get('/debug', DebugController::class)->name('debug')->withHead(
        title: 'Debug',
        description: 'Which deployment is serving this request',
    );
});

Route::get('/notes', NotesIndexController::class)->name('notes.index')->middleware(ProvideMarkdownResponse::class)->withHead(
    title: "David's Notes",
    description: 'Notes from David',
);
Route::get('/notes/{note}', [NoteController::class, 'show'])->name('notes.show')->can('view', 'note')->middleware(ProvideMarkdownResponse::class);

Route::get('/pages', [PageController::class, 'index'])->name('pages.index')->middleware(ProvideMarkdownResponse::class)->withHead(
    title: 'Pages',
    description: 'One-off pages on davidharting.com',
);
Route::get('/pages/{page}', [PageController::class, 'show'])->name('pages.show')->can('view', 'page')->middleware(ProvideMarkdownResponse::class);

Route::middleware(ProvideMarkdownResponse::class)->controller(MediaListController::class)->group(function () {
    Route::get('/media', 'finished')->name('media.index')->withHead(
        title: "David's Media Log",
        description: 'I track what I read, watch, and play here!',
    );
    Route::get('/media/in-progress', 'inProgress')->name('media.in-progress')->withHead(
        title: 'In progress · Media Log',
        description: 'What David is reading, watching, and playing right now',
    );
    Route::get('/media/backlog', 'backlog')->name('media.backlog')->withHead(
        title: 'Backlog · Media Log',
        description: 'What David wants to read, watch, and play',
    );
    Route::get('/media/abandoned', 'abandoned')->name('media.abandoned')->withHead(
        title: 'Abandoned · Media Log',
        description: 'What David started and set aside',
    );
});
Route::get('/media/log', function () {
    return redirect()->route('media.index', request()->query());
});
Route::get('/media/{media}', [MediaController::class, 'show'])->name('media.show')->can('view', 'media')->whereNumber('media');
Route::post('/media/{media}/shortlist', [MediaShortlistController::class, 'store'])->name('media.shortlist.store')->middleware('auth')->can('update', 'media')->whereNumber('media');
Route::delete('/media/{media}/shortlist', [MediaShortlistController::class, 'destroy'])->name('media.shortlist.destroy')->middleware('auth')->can('update', 'media')->whereNumber('media');

Route::view('/tools/text', 'tools.text-transformer')->name('tools.text')->withHead(
    title: 'Text transformer',
    description: 'Turn text into Unicode superscript, subscript or small caps',
);

Route::redirect('/skills', 'https://github.com/davidharting/skills');
Route::redirect('/dotfiles', 'https://github.com/davidharting/dotfiles');
Route::redirect('/github', 'https://github.com/davidharting');
Route::redirect('/linkedin', 'https://www.linkedin.com/in/davidharting');
Route::redirect('/bluesky', 'https://bsky.app/profile/davidharting.com');

Route::withHead(robots: 'noindex, nofollow')->middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit')->withHead(title: 'Account');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/fileshare/create', [FileShareController::class, 'create'])->name('fileshare.create');
    Route::post('/fileshare', [FileShareController::class, 'store'])->name('fileshare.store');
    Route::get('/fileshare/{path}', [FileShareController::class, 'show'])->name('fileshare.show')->where('path', '.*');
});

Route::withHead(robots: 'noindex, nofollow')->middleware('auth')->group(function () {
    Route::get('/memories', [MemoriesController::class, 'index'])->name('memories.index')->withHead(title: 'Memories')->can('viewAny', Month::class);
    Route::get('/memories/earlier', EarlierMonthController::class)->name('memories.earlier')->withHead(title: 'Choose a month')->can('viewAny', Month::class);
    Route::get('/memories/{month}', [MemoriesController::class, 'show'])->name('memories.show')->where('month', '\d{4}-\d{2}')->can('view', 'month');
    Route::get('/memories/{month}/write', MemoryEditorController::class)->name('memories.write')->where('month', '\d{4}-\d{2}')->can('write', 'month');
    Route::get('/memories/photos/{photo}/{variant}', [MemoryPhotoController::class, 'show'])->name('memories.photos.show')->whereNumber('photo')->whereIn('variant', ['web', 'thumbnail'])->can('view', 'photo');
});

Route::withHead(robots: 'noindex, nofollow')->middleware('auth')->group(function () {
    Route::get('/words', [WordController::class, 'index'])->name('words.index')->withHead(title: 'Words')->can('viewAny', Word::class);
    // These two are above any /words/{word} route, which would otherwise take "search" or "practice" for a word.
    Route::get('/words/search', [WordController::class, 'search'])->name('words.search')->withHead(title: 'Search words')->can('viewAny', Word::class);
    Route::view('/words/practice', 'words.practice')->name('words.practice')->withHead(title: 'Practice')->can('viewAny', Flashcard::class);
    Route::get('/words/{word:word}', [WordController::class, 'show'])->name('words.show')->where('word', '.+')->can('view', 'word');
});

require __DIR__.'/auth.php';
