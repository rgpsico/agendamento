<?php

use App\Http\Controllers\AgendaController;
use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SiteArtigoPublicPageController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;



Route::get('/', [SiteController::class, 'mostrarDominio']);

Route::get('/blog', [SiteArtigoPublicPageController::class, 'index'])->name('public.blog.index');
Route::get('/blog/{slug}', [SiteArtigoPublicPageController::class, 'show'])->name('public.blog.show');




Route::get('/registrar_escola', [HomeController::class, 'registerProf'])->name('public.registerProf');
Route::get('/loginGoogle', [HomeController::class, 'handleGoogleCallback'])->name('public.googleAuth');


Route::get('/registrar_escola', [HomeController::class, 'registerProf'])->name('public.registerProf');
Route::get('/loginGoogle', [HomeController::class, 'handleGoogleCallback'])->name('public.googleAuth.prof');


Route::get('/login', function () {
    return view('auth.login');
});


Route::post('/gerar-ssl', [SiteController::class, 'gerarSSL'])->name('admin.gerarSSL');
Route::get('/registerProf', [HomeController::class, 'registerProf'])->name('home.registerProf');
Route::get('/registerAluno', [HomeController::class, 'registerAluno'])->name('home.registerAluno');

Route::get('/login', [HomeController::class, 'login'])->name('home.login');

Route::get('/agendamento', [HomeController::class, 'index'])->name('home.index');
Route::get('/{id}/empresa', [HomeController::class, 'show'])->name('home.show');
Route::get('/{id}/bokking', [HomeController::class, 'booking'])->name('home.booking');
Route::get('/{id}/checkout', [HomeController::class, 'checkout'])->name('home.checkout');
Route::get('/{user_id}/checkoutAuth', [HomeController::class, 'checkoutAuth'])->name('home.checkoutAuth')->middleware('auth');
Route::get('/{id}/checkoutsucesso', [HomeController::class, 'checkoutSucesso'])->name('home.checkoutsucesso');


Route::post('/agendar', [AgendaController::class, 'store'])->name('agendamento.pagamento');


Route::get('/notificacoes/usuario', [NotificationController::class, 'getUserNotifications']);
Route::get('/notificacoes/empresa', [NotificationController::class, 'getEmpresaNotifications']);
Route::post('/notificacao/lida/{id}', [NotificationController::class, 'markAsRead']);

Route::prefix('public')->group(function () {
    // Route::group(['prefix' => '/categoria'], function () {
    //     Route::get('/', [CategoryController::class, 'index'])->name('category.index');
    //     Route::get('/{id}/show', [CategoryController::class, 'show'])->name('category.show');
    //     Route::get('/create', [CategoryController::class, 'create'])->name('category.create');
    //     Route::get('/{id}/edit', [CategoryController::class, 'edit'])->name('category.edit');
    //     Route::post('/{id}/update', [CategoryController::class, 'update'])->name('category.update');
    //     Route::post('/post', [CategoryController::class, 'store'])->name('category.store');
    //     Route::delete('/{id}/destroy', [CategoryController::class, 'destroy'])->name('category.destroy');
    // });
});

// Link pessoal do aluno (sem senha): aulas, desmarcar, remarcar e mensalidades
Route::prefix('minhas-aulas/{token}')->where(['token' => '[A-Za-z0-9]{40}'])->middleware('throttle:40,1')->group(function () {
    Route::get('/', [\App\Http\Controllers\Aulas\AreaAlunoController::class, 'index'])->name('area-aluno.index');
    Route::post('/desmarcar/{agendamento}', [\App\Http\Controllers\Aulas\AreaAlunoController::class, 'desmarcar'])->whereNumber('agendamento')->name('area-aluno.desmarcar');
    Route::get('/reposicao/{credito}', [\App\Http\Controllers\Aulas\AreaAlunoController::class, 'horarios'])->whereNumber('credito')->name('area-aluno.horarios');
    Route::post('/reposicao/{credito}', [\App\Http\Controllers\Aulas\AreaAlunoController::class, 'remarcar'])->whereNumber('credito')->name('area-aluno.remarcar');
});
