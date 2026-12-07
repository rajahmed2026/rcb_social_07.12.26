<?php

use App\Http\Controllers\Admin\ApplicationController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\RoleIconController;
use App\Http\Controllers\Admin\SliderController;
use App\Http\Controllers\Admin\StatusController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\GalleryController as AdminGalleryController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\MatchController as AdminMatchController;
use App\Http\Controllers\Admin\NewsController as AdminNewsController;
use App\Http\Controllers\Admin\PageContentController;
use App\Http\Controllers\Admin\PlayerController as AdminPlayerController;
use App\Http\Controllers\Admin\SquadController;
use App\Http\Controllers\Admin\ScoreboardController;
use App\Http\Controllers\Admin\LiveScoringController;
use App\Http\Controllers\Admin\SponsorController as AdminSponsorController;
use App\Http\Controllers\Admin\TournamentController;
use App\Http\Controllers\Admin\TeamController as AdminTeamController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PlayerApplicationController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SponsorController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/login', fn () => redirect()->route('admin.login'))->name('login.alias');
Route::get('/dashboard', fn () => redirect()->route('admin.dashboard'))->name('dashboard.alias');

Route::get('/be-a-player', [PlayerApplicationController::class, 'create'])->name('be-a-player.create');
Route::post('/be-a-player', [PlayerApplicationController::class, 'store'])->name('be-a-player.store');

Route::get('/fixtures', [MatchController::class, 'index'])->name('fixtures.index');
Route::get('/matches', fn (Request $request) => redirect()->route('fixtures.index', $request->query()))->name('matches.legacy');
Route::get('/scoreboard/{match}', [MatchController::class, 'show'])->name('scoreboard.show');
Route::get('/live-score/{match}', [MatchController::class, 'live'])->name('live-score.show');
Route::get('/live-score/{match}/data', [MatchController::class, 'liveData'])->name('live-score.data');
Route::get('/matches/{match}', fn (string $match) => redirect()->route('scoreboard.show', $match))->name('matches.show-legacy');

Route::get('/players', [PlayerController::class, 'index'])->name('players.index');
Route::get('/player/profile/{player}', [PlayerController::class, 'profile'])->name('players.profile');
Route::get('/players/profile/{player}', fn (string $player) => redirect()->route('players.profile', $player))->name('players.profile-legacy');
Route::get('/players/{player}', fn (string $player) => redirect()->route('players.profile', $player))->name('players.legacy');

Route::get('/news', [NewsController::class, 'index'])->name('news.index');
Route::get('/news/detail/{post}', [NewsController::class, 'show'])->name('news.show');

Route::get('/sponsors', [SponsorController::class, 'index'])->name('sponsors.index');

Route::get('/about', [PageController::class, 'about'])->name('pages.about');
Route::get('/gallery', [PageController::class, 'gallery'])->name('pages.gallery');
Route::get('/gallery/videos', [PageController::class, 'galleryVideos'])->name('pages.gallery-videos');
Route::get('/records', [PageController::class, 'records'])->name('pages.records');
Route::get('/teams', [PageController::class, 'teams'])->name('pages.teams');
Route::get('/teams/profile/{team}', [PageController::class, 'teamProfile'])->name('teams.profile');
Route::get('/teams/{team}', fn (string $team) => redirect()->route('teams.profile', $team))->name('teams.legacy');
Route::get('/contact', [PageController::class, 'contact'])->name('pages.contact');

Route::get('/search/live', [SearchController::class, 'live'])->name('search.live');
Route::get('/search', SearchController::class)->name('search');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.post');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('admin.auth')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('dashboard', fn () => redirect()->route('admin.dashboard'))->name('dashboard.redirect');
        Route::post('status/{resource}/{id}', [StatusController::class, 'toggle'])
            ->whereNumber('id')
            ->name('status.toggle');

        Route::get('players/export', [AdminPlayerController::class, 'export'])->name('players.export');
        Route::resource('players', AdminPlayerController::class);
        Route::get('matches/export', [AdminMatchController::class, 'export'])->name('matches.export');
        Route::resource('matches', AdminMatchController::class)->except(['show']);
        Route::resource('news', AdminNewsController::class)->except(['show'])->parameters(['news' => 'post']);
        Route::resource('sponsors', AdminSponsorController::class)->except(['show']);
        Route::resource('teams', AdminTeamController::class)->except(['show']);
        Route::resource('tournaments', TournamentController::class)->except(['show']);
        Route::resource('locations', LocationController::class);
        Route::resource('users', UserController::class)->except(['show']);
        Route::resource('roles', RoleController::class);
        Route::resource('permissions', PermissionController::class);
        Route::resource('faqs', FaqController::class);
        Route::resource('role-icons', RoleIconController::class)->names('role_icons');
        Route::resource('sliders', SliderController::class);

        Route::get('squads', [SquadController::class, 'index'])->name('squads.index');
        Route::get('squads/create', [SquadController::class, 'create'])->name('squads.create');
        Route::post('squads', [SquadController::class, 'store'])->name('squads.store');
        Route::get('squads/{match}/edit', [SquadController::class, 'edit'])->name('squads.edit');
        Route::put('squads/{match}', [SquadController::class, 'update'])->name('squads.update');
        Route::delete('squads/{match}', [SquadController::class, 'destroy'])->name('squads.destroy');

        Route::get('scoreboards', [ScoreboardController::class, 'index'])->name('scoreboards.index');
        Route::get('scoreboards/create', [ScoreboardController::class, 'create'])->name('scoreboards.create');
        Route::get('scoreboards/{match}/edit', [ScoreboardController::class, 'edit'])->name('scoreboards.edit');
        Route::put('scoreboards/{match}', [ScoreboardController::class, 'update'])->name('scoreboards.update');
        Route::get('live-scoring', [LiveScoringController::class, 'index'])->name('live_scoring.index');
        Route::get('live-scoring/{match}', [LiveScoringController::class, 'console'])->name('live_scoring.console');
        Route::get('live-scoring/{match}/state', [LiveScoringController::class, 'state'])->name('live_scoring.state');
        Route::post('live-scoring/{match}/start', [LiveScoringController::class, 'start'])->name('live_scoring.start');
        Route::put('live-scoring/{match}/toss', [LiveScoringController::class, 'toss'])->name('live_scoring.toss');
        Route::put('live-scoring/{match}/crease', [LiveScoringController::class, 'crease'])->name('live_scoring.crease');
        Route::post('live-scoring/{match}/delivery', [LiveScoringController::class, 'delivery'])->name('live_scoring.delivery');
        Route::post('live-scoring/{match}/undo', [LiveScoringController::class, 'undo'])->name('live_scoring.undo');
        Route::post('live-scoring/{match}/second-innings', [LiveScoringController::class, 'secondInnings'])->name('live_scoring.second_innings');
        Route::put('live-scoring/{match}/note', [LiveScoringController::class, 'note'])->name('live_scoring.note');
        Route::post('live-scoring/{match}/finish', [LiveScoringController::class, 'finish'])->name('live_scoring.finish');
        Route::resource('gallery', AdminGalleryController::class)->except(['show']);

        Route::get('pages/about', [PageContentController::class, 'about'])->name('pages.about.edit');
        Route::put('pages/about', [PageContentController::class, 'updateAbout'])->name('pages.about.update');
        Route::get('pages/contact', [PageContentController::class, 'contact'])->name('pages.contact.edit');
        Route::put('pages/contact', [PageContentController::class, 'updateContact'])->name('pages.contact.update');

        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');

        Route::get('database-export', [\App\Http\Controllers\Admin\DatabaseController::class, 'export'])->name('database.export');
        Route::post('database-import', [\App\Http\Controllers\Admin\DatabaseController::class, 'import'])->name('database.import');

        Route::get('applications', [ApplicationController::class, 'index'])->name('applications.index');
        Route::get('applications/export', [ApplicationController::class, 'export'])->name('applications.export');
        Route::delete('applications/{application}', [ApplicationController::class, 'destroy'])->name('applications.destroy');
    });
});
