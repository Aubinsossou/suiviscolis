<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminContactController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminPartnerController;
use App\Http\Controllers\AdminRouteController;
use App\Http\Controllers\AdminShipmentController;
use App\Http\Controllers\AdminShippingController;
use App\Http\Controllers\AdminStaffController;
use App\Http\Controllers\AdminSupportController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CustomerAccountController;
use App\Http\Controllers\CustomerShippingController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\LegacyRedirectController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureCustomer;
use App\Http\Middleware\EnsureDriver;
use App\Http\Middleware\EnsureEmployee;
use Illuminate\Support\Facades\Route;

Route::get('/robots.txt', [PublicSiteController::class, 'robots']);
Route::get('/sitemap.xml', [PublicSiteController::class, 'sitemap']);

Route::get('/dhl', [PublicSiteController::class, 'dhlPreview'])->name('dhl.preview');

Route::get('/', [PublicSiteController::class, 'tracking'])->name('tracking');

Route::post('/sendung/{shipment:tracking_number}/anfrage', [PublicSiteController::class, 'requestDeliveryChange'])->middleware('throttle:5,10')->name('tracking.request');

Route::get('/sendung/{shipment:tracking_number}/zustellnachweis', [PublicSiteController::class, 'proof'])->name('tracking.proof');

Route::get('/informationen/{slug}', [PublicSiteController::class, 'showInformation'])->where('slug', '[a-z-]+')->name('legal.show');
Route::get('/informations/{slug}', [PublicSiteController::class, 'redirectLegacyInformation']);

foreach (['/contact' => '/kontakt', '/contact-professionnel' => '/geschaeftskunden-kontakt', '/devenir-client-professionnel' => '/geschaeftskunde-werden', '/expedier' => '/versand', '/compte' => '/konto', '/compte/connexion' => '/konto/anmelden', '/compte/inscription' => '/konto/registrieren', '/compte/mot-de-passe-oublie' => '/konto/passwort-vergessen'] as $oldPath => $newPath) {
    Route::redirect($oldPath, $newPath, 301);
}
Route::get('/signalement/{shipment:tracking_number}', [LegacyRedirectController::class, 'report']);
Route::get('/compte/reinitialiser/{token}', [LegacyRedirectController::class, 'passwordReset']);
Route::get('/suivi/{shipment:tracking_number}/preuve', [LegacyRedirectController::class, 'proof']);
Route::get('/kontakt', [ContactController::class, 'form'])->name('contact.form');
Route::get('/geschaeftskunde-werden', [ContactController::class, 'professional'])->name('contact.professional');
Route::get('/geschaeftskunden-kontakt', [ContactController::class, 'business'])->name('contact.business');
Route::post('/kontakt', [ContactController::class, 'store'])->middleware('throttle:5,10')->name('contact.store');

Route::get('/meldung/{shipment:tracking_number}', [ContactController::class, 'reportCreate'])->name('report.create');
Route::post('/meldung/{shipment:tracking_number}', [ContactController::class, 'reportStore'])->middleware('throttle:5,10')->name('report.store');

Route::middleware(EnsureCustomer::class)->prefix('versand')->group(function () {
    Route::get('/', [CustomerShippingController::class, 'form'])->name('shipping.form');
    Route::post('/angebot', [CustomerShippingController::class, 'quote'])->middleware('throttle:15,10')->name('shipping.quote');
    Route::get('/zusammenfassung', [CustomerShippingController::class, 'review'])->name('shipping.review');
    Route::post('/bestaetigen', [CustomerShippingController::class, 'confirm'])->middleware('throttle:5,10')->name('shipping.confirm');
    Route::get('/anfragen/{shippingRequest}/dokument', [CustomerShippingController::class, 'document'])->name('shipping.document');
    Route::get('/bestaetigung', [CustomerShippingController::class, 'confirmation'])->name('shipping.confirmation');
});

Route::get('/konto/registrieren', [CustomerAccountController::class, 'register'])->name('account.register');
Route::post('/konto/registrieren', [CustomerAccountController::class, 'storeRegistration'])->middleware('throttle:5,1');
Route::get('/konto/anmelden', [CustomerAccountController::class, 'login'])->name('account.login');
Route::post('/konto/anmelden', [CustomerAccountController::class, 'authenticate'])->middleware('throttle:5,1');
Route::get('/konto/passwort-vergessen', [CustomerAccountController::class, 'passwordRequest'])->name('password.request');
Route::post('/konto/passwort-vergessen', [CustomerAccountController::class, 'passwordEmail'])->middleware('throttle:5,10')->name('password.email');
Route::get('/konto/passwort-zuruecksetzen/{token}', [CustomerAccountController::class, 'passwordReset'])->name('password.reset');
Route::post('/konto/passwort-zuruecksetzen', [CustomerAccountController::class, 'passwordUpdate'])->middleware('throttle:5,10')->name('password.update');
Route::get('/konto/verifizieren/{id}/{hash}', [CustomerAccountController::class, 'verificationVerify'])->middleware(['auth', 'signed', 'throttle:6,1'])->name('verification.verify');
Route::post('/konto/verifizieren/renvoyer', [CustomerAccountController::class, 'verificationSend'])->middleware('throttle:3,10')->name('verification.send');
Route::get('/konto', [CustomerAccountController::class, 'index'])->name('account.index');
Route::post('/konto/abmelden', [CustomerAccountController::class, 'logout'])->name('account.logout');

Route::get('/admin/login', [AdminAuthController::class, 'login'])->name('login');
Route::post('/admin/login', [AdminAuthController::class, 'authenticate'])->middleware('throttle:5,1');
Route::get('/equipe/connexion', [EmployeeController::class, 'login'])->name('employee.login');
Route::post('/equipe/connexion', [EmployeeController::class, 'authenticate'])->middleware('throttle:5,1');
Route::middleware(['auth', EnsureEmployee::class])->prefix('equipe')->group(function () {
    Route::get('/', [EmployeeController::class, 'index'])->name('employee.index');
    Route::post('/colis/{shipment}/etape', [EmployeeController::class, 'event'])->name('employee.event');
    Route::post('/deconnexion', [EmployeeController::class, 'logout'])->name('employee.logout');
});

Route::get('/livreur/connexion', [DriverController::class, 'login'])->name('driver.login');
Route::post('/livreur/connexion', [DriverController::class, 'authenticate'])->middleware('throttle:5,1');
Route::middleware(['auth', EnsureDriver::class])->prefix('livreur')->group(function () {
    Route::get('/', [DriverController::class, 'index'])->name('driver.index');
    Route::post('/colis/{shipment}/etape', [DriverController::class, 'event'])->name('driver.event');
    Route::post('/colis/{shipment}/livraison', [DriverController::class, 'deliver'])->name('driver.deliver');
    Route::post('/deconnexion', [DriverController::class, 'logout'])->name('driver.logout');
});

Route::middleware('auth')->prefix('admin')->group(function () {
    Route::middleware(EnsureAdmin::class)->group(function () {
        Route::post('/expeditions/{shippingRequest}/paiement', [AdminShippingController::class, 'shippingPaid'])->name('admin.shipping.paid');
        Route::post('/expeditions/{shippingRequest}/reception', [AdminShippingController::class, 'shippingReceive'])->name('admin.shipping.receive');
        Route::get('/contacts', [AdminContactController::class, 'contacts'])->name('admin.contacts');
        Route::post('/contacts/{contact}/statut', [AdminContactController::class, 'contactsStatus'])->name('admin.contacts.status');
        Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.index');
        Route::get('/partenaires', [AdminPartnerController::class, 'index'])->name('admin.partners');
        Route::post('/partenaires', [AdminPartnerController::class, 'store'])->name('admin.partners.store');
        Route::post('/partenaires/{partner}', [AdminPartnerController::class, 'update'])->name('admin.partners.update');
        Route::post('/partenaires/{partner}/boutiques', [AdminPartnerController::class, 'storeSite'])->name('admin.partner-sites.store');
        Route::post('/boutiques/{site}', [AdminPartnerController::class, 'updateSite'])->name('admin.partner-sites.update');
        Route::post('/shipments/{shipment}/source', [AdminPartnerController::class, 'assign'])->name('admin.shipments.source');
        Route::get('/corbeille', [AdminShipmentController::class, 'shipmentsTrash'])->name('admin.shipments.trash');
        Route::delete('/shipments/{shipment}', [AdminShipmentController::class, 'shipmentsDelete'])->name('admin.shipments.delete');
        Route::post('/corbeille/{id}/restaurer', [AdminShipmentController::class, 'shipmentsRestore'])->whereNumber('id')->name('admin.shipments.restore');
        Route::get('/expeditions', [AdminShippingController::class, 'index'])->name('admin.shipping');
        Route::post('/tarifs', [AdminShippingController::class, 'ratesStore'])->name('admin.rates.store');
        Route::post('/tarifs/{rate}', [AdminShippingController::class, 'ratesUpdate'])->name('admin.rates.update');
        Route::post('/tarifs/{rate}/activation', [AdminShippingController::class, 'ratesActivation'])->name('admin.rates.activation');
        Route::post('/expeditions/{shippingRequest}/statut', [AdminShippingController::class, 'shippingStatus'])->name('admin.shipping.status');
        Route::post('/expeditions/{shippingRequest}/creer-colis', [AdminShippingController::class, 'shippingConvert'])->name('admin.shipping.convert');
        Route::get('/diagnostic', [AdminDashboardController::class, 'diagnostic'])->name('admin.diagnostic');
        Route::get('/shipments/{shipment}/document', [AdminShipmentController::class, 'shipmentsDocument'])->name('admin.shipments.document');
        Route::post('/staff/{staff}/activation', [AdminStaffController::class, 'staffActivation'])->name('admin.staff.activation');
        Route::post('/staff', [AdminStaffController::class, 'staffStore'])->name('admin.staff.store');
        Route::post('/demandes/{deliveryRequest}', [AdminSupportController::class, 'requestsUpdate'])->name('admin.requests.update');
        Route::post('/shipments/{shipment}/notifications', [AdminShipmentController::class, 'notifications'])->name('admin.notifications');
        Route::get('/shipments/{shipment}/label', [AdminShipmentController::class, 'label'])->name('admin.label');
        Route::post('/reports/{report}', [AdminSupportController::class, 'reportsUpdate'])->name('admin.reports.update');
        Route::post('/geocode', [AdminRouteController::class, 'geocode'])->middleware('throttle:20,1')->name('admin.geocode');
        Route::post('/route-preview', [AdminRouteController::class, 'routePreview'])->middleware('throttle:20,1')->name('admin.route-preview');
        Route::post('/shipments', [AdminShipmentController::class, 'store'])->name('admin.store');
        Route::post('/shipments/{shipment}/delivery-code', [AdminShipmentController::class, 'deliveryCode'])->name('admin.delivery-code');
        Route::post('/shipments/{shipment}/delivery-code/afficher', [AdminShipmentController::class, 'deliveryCodeShow'])->name('admin.delivery-code.show');
        Route::post('/shipments/{shipment}/assign', [AdminShipmentController::class, 'assign'])->name('admin.assign');
        Route::get('/shipments/{shipment}/proof', [AdminShipmentController::class, 'proof'])->name('admin.proof');
        Route::post('/shipments/{shipment}/postal-code', [AdminShipmentController::class, 'postal'])->name('admin.postal');
        Route::post('/shipments/{shipment}/dispatch-email', [AdminShipmentController::class, 'dispatchEmail'])->name('admin.dispatch.email');
        Route::post('/shipments/{shipment}/simulation', [AdminRouteController::class, 'simulation'])->name('admin.simulation');
        Route::post('/shipments/{shipment}/window', [AdminRouteController::class, 'window'])->name('admin.window');
        Route::post('/shipments/{shipment}/start-delivery', [AdminRouteController::class, 'deliveryStart'])->name('admin.delivery.start');
        Route::post('/shipments/{shipment}/adjust-delivery', [AdminRouteController::class, 'deliveryAdjust'])->name('admin.delivery.adjust');
        Route::post('/shipments/{shipment}/position', [AdminRouteController::class, 'position'])->name('admin.position');
        Route::post('/shipments/{shipment}/events', [AdminShipmentController::class, 'events'])->name('admin.events');
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
    });
});
