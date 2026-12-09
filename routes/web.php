<?php

use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\BookingCreateController;
use App\Http\Controllers\Admin\CatalogAdminController;
use App\Http\Controllers\Admin\CategoryCrudController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EarningsController;
use App\Http\Controllers\Admin\FrontDeskController;
use App\Http\Controllers\Admin\LoyaltyController;
use App\Http\Controllers\Admin\PlanCrudController;
use App\Http\Controllers\Admin\PricingController;
use App\Http\Controllers\Admin\ReminderController;
use App\Http\Controllers\Admin\ServiceCrudController;
use App\Http\Controllers\Admin\StyleCrudController;
use App\Http\Controllers\Admin\TeamCrudController;
use App\Http\Controllers\Admin\TillController;
use App\Http\Controllers\PaymentProofController;
use App\Http\Controllers\Site\AccountController;
use App\Http\Controllers\Site\BookController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\LegalController;
use App\Http\Controllers\Site\PlanController;
use App\Http\Controllers\Site\ServiceController;
use App\Http\Controllers\Site\SkinController;
use App\Http\Controllers\Site\StyleController;
use App\Http\Controllers\Site\VisitController;
use App\Http\Middleware\EnsureStaff;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public site
|--------------------------------------------------------------------------
|
| Anyone. Marketing, prices, the gallery and the ways to book.
|
*/

Route::get('/', HomeController::class)->name('home');
Route::get('services', ServiceController::class)->name('services');
Route::get('styles', [StyleController::class, 'index'])->name('styles');
Route::get('styles/{slug}', [StyleController::class, 'show'])->name('styles.show');
Route::get('skin', SkinController::class)->name('skin');
Route::get('plans', PlanController::class)->name('plans');
Route::get('visit', VisitController::class)->name('visit');

/*
 * The legal pages. Public and unauthenticated on purpose: the app stores and
 * anyone deciding whether to give us a number must be able to read these
 * without an account.
 */
Route::get('privacy', [LegalController::class, 'privacy'])->name('privacy');
Route::get('terms', [LegalController::class, 'terms'])->name('terms');
Route::get('policies', [LegalController::class, 'policies'])->name('policies');
Route::get('legal/{document}/download', [LegalController::class, 'download'])
    ->whereIn('document', ['privacy', 'terms', 'cookies', 'payment-terms', 'data-deletion', 'accessibility'])
    ->name('legal.download');

/*
 * The booking wizard. Lookup is rate limited because it answers "is this
 * number known to you", which is exactly what someone enumerating numbers
 * would want to ask repeatedly.
 */
Route::get('book', [BookController::class, 'show'])->name('book');
Route::post('book/lookup', [BookController::class, 'lookup'])
    ->middleware('throttle:10,1')->name('booking.lookup');
Route::get('book/availability', [BookController::class, 'availability'])
    ->middleware('throttle:60,1')->name('booking.availability');
Route::post('book', [BookController::class, 'store'])
    ->middleware('throttle:10,1')->name('booking.store');
Route::get('booked/{appointment}', [BookController::class, 'confirmed'])->name('booking.confirmed');

/*
 * A client's own page. Signing in on the site used to land them on the staff
 * dashboard, which they had no permission for; everything here already
 * existed in the app and the two are meant to match.
 */
/*
 * A proof of payment, to whoever is entitled to see it.
 *
 * auth:sanctum rather than auth so the one route serves both surfaces: a
 * session on the desk machine, a token from a handset.
 */
Route::get('payments/{payment}/proof', PaymentProofController::class)
    ->middleware('auth:sanctum')
    ->name('payments.proof');

Route::middleware('auth')->group(function () {
    Route::get('account', [AccountController::class, 'show'])->name('account');
    Route::put('account/bookings/{appointment}/cancel', [AccountController::class, 'cancel'])
        ->name('account.cancel');
});

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
|
| Staff, behind auth.
|
*/

/*
 * EnsureStaff before verified: a client who lands here is at the wrong door,
 * not a failed request, and should be sent to their own page rather than
 * asked to verify an email they may not have.
 */
Route::middleware(['auth', EnsureStaff::class, 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('pricing', [PricingController::class, 'index'])
            ->middleware('can:price.view')->name('pricing');
        Route::put('pricing/{service}', [PricingController::class, 'update'])
            ->middleware('can:price.update')->name('pricing.update');

        Route::get('bookings', [BookingController::class, 'index'])
            ->middleware('can:appointment.view.branch')->name('bookings');

        /*
         * The front desk: find whoever is standing there, by number, name or
         * the reference off their phone, then put them in a chair.
         *
         * Gated on appointment.checkin, which is the right question for a
         * desk: reception holds it, and so does a barber, so a barber can
         * work the desk when nobody is on it. What they may do once there is
         * narrower — reception moves any booking to any chair, a barber only
         * ever takes one onto himself — which FrontDeskController enforces.
         */
        Route::get('desk', [FrontDeskController::class, 'index'])
            ->middleware('can:appointment.checkin')->name('desk');
        Route::put('desk/{appointment}/barber', [FrontDeskController::class, 'assign'])
            ->middleware('can:appointment.checkin')->name('desk.assign');

        Route::get('bookings/create', [BookingCreateController::class, 'create'])
            ->middleware('can:appointment.create')->name('bookings.create');
        Route::post('bookings', [BookingCreateController::class, 'store'])
            ->middleware('can:appointment.create')->name('bookings.store');
        Route::get('bookings/clients', [BookingCreateController::class, 'findClient'])
            ->middleware('can:client.view')->name('bookings.clients');
        Route::get('bookings/availability', [BookingCreateController::class, 'availability'])
            ->middleware('can:appointment.create')->name('bookings.availability');

        /*
         * The till, and the queue of proofs somebody has to check. Taking
         * money and voiding it are different rights: anyone on the desk can
         * take a payment, only a manager can declare one never arrived.
         */
        Route::get('till', [TillController::class, 'index'])
            ->middleware('can:payment.take')->name('till');
        Route::post('till/{appointment}', [TillController::class, 'store'])
            ->middleware('can:payment.take')->name('till.store');
        Route::put('till/{payment}/confirm', [TillController::class, 'confirm'])
            ->middleware('can:payment.take')->name('till.confirm');
        Route::put('till/{payment}/reject', [TillController::class, 'reject'])
            ->middleware('can:sale.void')->name('till.reject');

        /*
         * Payroll is not done on a phone, so the owner's floor view gets a
         * desktop of its own, over a range rather than a day.
         */
        Route::get('earnings', [EarningsController::class, 'index'])
            ->middleware('can:staff.commission.view')->name('earnings');

        // One tap each, from the diary, for a barber working off the desk
        // machine rather than their own handset.
        Route::put('bookings/{appointment}/start', [BookingController::class, 'start'])
            ->middleware('can:appointment.checkin')->name('bookings.start');
        Route::put('bookings/{appointment}/finish', [BookingController::class, 'finish'])
            ->middleware('can:appointment.complete')->name('bookings.finish');

        Route::get('reminders', [ReminderController::class, 'index'])
            ->middleware('can:client.view')->name('reminders');
        Route::put('reminders/settings', [ReminderController::class, 'updateSettings'])
            ->middleware('can:settings.manage')->name('reminders.settings');
        Route::put('reminders/client', [ReminderController::class, 'updateClient'])
            ->middleware('can:client.update')->name('reminders.client');
        Route::put('reminders/messaged', [ReminderController::class, 'markClientMessaged'])
            ->middleware('can:message.send')->name('reminders.messaged');
        Route::put('reminders/{reminder}/sent', [ReminderController::class, 'markSent'])
            ->middleware('can:message.send')->name('reminders.sent');
        Route::put('bookings/{appointment}/status', [BookingController::class, 'updateStatus'])
            ->middleware('can:appointment.update')->name('bookings.status');

        Route::get('services', [CatalogAdminController::class, 'services'])
            ->middleware('can:service.view')->name('services');
        Route::put('services/{service}/toggle', [CatalogAdminController::class, 'toggleService'])
            ->middleware('can:service.update')->name('services.toggle');
        Route::get('services/create', [ServiceCrudController::class, 'create'])
            ->middleware('can:service.create')->name('services.create');
        Route::post('services', [ServiceCrudController::class, 'store'])
            ->middleware('can:service.create')->name('services.store');
        Route::get('services/{service}/edit', [ServiceCrudController::class, 'edit'])
            ->middleware('can:service.update')->name('services.edit');
        Route::put('services/{service}', [ServiceCrudController::class, 'update'])
            ->middleware('can:service.update')->name('services.update');
        Route::delete('services/{service}', [ServiceCrudController::class, 'destroy'])
            ->middleware('can:service.update')->name('services.destroy');

        Route::get('categories', [CategoryCrudController::class, 'index'])
            ->middleware('can:service.view')->name('categories');
        Route::post('categories', [CategoryCrudController::class, 'store'])
            ->middleware('can:service.create')->name('categories.store');
        Route::put('categories/{category}', [CategoryCrudController::class, 'update'])
            ->middleware('can:service.update')->name('categories.update');
        Route::delete('categories/{category}', [CategoryCrudController::class, 'destroy'])
            ->middleware('can:service.update')->name('categories.destroy');

        Route::get('styles', [CatalogAdminController::class, 'styles'])
            ->middleware('can:service.view')->name('styles');
        Route::put('styles/{style}/feature', [CatalogAdminController::class, 'toggleStyleFeatured'])
            ->middleware('can:service.update')->name('styles.feature');
        Route::get('styles/create', [StyleCrudController::class, 'create'])
            ->middleware('can:service.create')->name('styles.create');
        Route::post('styles', [StyleCrudController::class, 'store'])
            ->middleware('can:service.create')->name('styles.store');
        Route::get('styles/{style}/edit', [StyleCrudController::class, 'edit'])
            ->middleware('can:service.update')->name('styles.edit');
        // POST not PUT: a photo upload has to be multipart, which PHP does not
        // parse on a PUT body. _method spoofing is handled by Laravel.
        Route::post('styles/{style}', [StyleCrudController::class, 'update'])
            ->middleware('can:service.update')->name('styles.update');
        Route::delete('styles/{style}', [StyleCrudController::class, 'destroy'])
            ->middleware('can:service.update')->name('styles.destroy');

        Route::get('plans', [CatalogAdminController::class, 'plans'])
            ->middleware('can:plan.manage')->name('plans');
        Route::get('plans/create', [PlanCrudController::class, 'create'])
            ->middleware('can:plan.manage')->name('plans.create');
        Route::post('plans', [PlanCrudController::class, 'store'])
            ->middleware('can:plan.manage')->name('plans.store');
        Route::get('plans/{plan}/edit', [PlanCrudController::class, 'edit'])
            ->middleware('can:plan.manage')->name('plans.edit');
        Route::put('plans/{plan}', [PlanCrudController::class, 'update'])
            ->middleware('can:plan.manage')->name('plans.update');
        Route::delete('plans/{plan}', [PlanCrudController::class, 'destroy'])
            ->middleware('can:plan.manage')->name('plans.destroy');

        Route::get('loyalty', [LoyaltyController::class, 'index'])
            ->middleware('can:loyalty.view')->name('loyalty');
        Route::put('loyalty', [LoyaltyController::class, 'update'])
            ->middleware('can:loyalty.adjust')->name('loyalty.update');
        Route::post('loyalty/adjust', [LoyaltyController::class, 'adjust'])
            ->middleware('can:loyalty.adjust')->name('loyalty.adjust');

        Route::get('team', [CatalogAdminController::class, 'team'])
            ->middleware('can:staff.view')->name('team');
        Route::get('team/new', [TeamCrudController::class, 'create'])
            ->middleware('can:staff.invite')->name('team.create');
        Route::post('team', [TeamCrudController::class, 'store'])
            ->middleware('can:staff.invite')->name('team.store');
        Route::get('team/{staffProfile}/edit', [TeamCrudController::class, 'edit'])
            ->middleware('can:staff.update')->name('team.edit');
        Route::post('team/{staffProfile}', [TeamCrudController::class, 'update'])
            ->middleware('can:staff.update')->name('team.update');

        Route::get('reviews', [CatalogAdminController::class, 'reviews'])
            ->middleware('can:review.view')->name('reviews');
        Route::put('reviews/{review}/toggle', [CatalogAdminController::class, 'toggleReview'])
            ->middleware('can:review.publish')->name('reviews.toggle');

        Route::get('branches', [CatalogAdminController::class, 'branches'])
            ->middleware('can:branch.view')->name('branches');
        Route::put('branches/{branch}/hours', [CatalogAdminController::class, 'updateBranchHours'])
            ->middleware('can:branch.update')->name('branches.hours');
    });
});

require __DIR__.'/settings.php';
