<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\FrontendController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::controller(FrontendController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/shop', 'shop')->name('shop.index');
    Route::get('/shop/collection/{category}', 'category')->name('shop.category');
    Route::get('/shop/{slug}', 'product')->name('shop.show');
    Route::get('/services', 'services')->name('services');
    Route::get('/services/{slug}', 'service')->name('services.show');
    Route::get('/projects', 'projects')->name('projects.index');
    Route::get('/projects/{project}', 'project')->name('projects.show');
    Route::get('/facility', 'facility')->name('facility');
    Route::get('/quality-materials', 'quality')->name('quality');
    Route::get('/corporate-bulk-orders', 'corporate')->name('corporate');
    Route::get('/about', 'about')->name('about');
    Route::get('/contact', 'contact')->name('contact');
    Route::get('/sitemap.xml', 'sitemap')->name('sitemap');
    Route::get('/{policy}', 'policy')->whereIn('policy', array_column(\App\Support\Policies::PAGES, 'slug'))->name('policy');
});

// Old URLs: the services page moved, and there is no separate drone page (drone parts are in Engineering & Functional Parts).
Route::permanentRedirect('/3d-printing', '/services');
Route::permanentRedirect('/drones', '/shop/collection/engineering-functional-parts');

// Quote / contact form submissions (saved to Admin → Enquiries).
Route::post('/enquiries', [EnquiryController::class, 'store'])->middleware('throttle:5,1')->name('enquiries.store');

// Customer accounts.
Route::controller(AccountController::class)->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', 'login')->name('login');
        Route::post('/login', 'authenticate')->middleware('throttle:10,1')->name('login.store');
        Route::get('/register', 'register')->name('register');
        Route::post('/register', 'storeRegistration')->middleware('throttle:10,1')->name('register.store');
        Route::get('/auth/google', [\App\Http\Controllers\GoogleLoginController::class, 'redirect'])->middleware('throttle:20,1')->name('auth.google');
        Route::get('/auth/google/callback', [\App\Http\Controllers\GoogleLoginController::class, 'callback'])->middleware('throttle:20,1')->name('auth.google.callback');
        Route::get('/forgot-password', 'forgotPassword')->name('password.request');
        Route::post('/forgot-password', 'sendResetLink')->middleware('throttle:5,1')->name('password.email');
        Route::get('/reset-password/{token?}', 'resetPassword')->name('password.reset');
        Route::post('/reset-password', 'updateForgottenPassword')->middleware('throttle:10,1')->name('password.update');
    });

    Route::middleware('auth')->group(function () {
        Route::post('/logout', 'logout')->name('logout');
        Route::get('/account', 'dashboard')->name('account');
        Route::get('/account/orders/{order}', 'order')->name('account.orders.show');
        Route::post('/account/orders/{order}/cancel', 'cancelOrder')->middleware('throttle:10,1')->name('account.orders.cancel');
        Route::get('/account/notifications/{notification}', 'openNotification')->name('account.notifications.open');
        Route::post('/account/notifications/read', 'readNotifications')->name('account.notifications.read');
        Route::put('/account', 'updateDetails')->name('account.update');
        Route::put('/account/address', 'updateAddress')->name('account.address');
        Route::post('/account/addresses', 'saveAddress')->middleware('throttle:30,1')->name('account.addresses.save');
        Route::post('/account/addresses/{id}/default', 'defaultAddress')->where('id', '[a-z0-9]+')->name('account.addresses.default');
        Route::delete('/account/addresses/{id}', 'deleteAddress')->where('id', '[a-z0-9]+')->name('account.addresses.delete');
        Route::put('/account/password', 'updatePassword')->name('account.password');
    });
});

// Shopping bag and checkout.
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart', [CartController::class, 'store'])->middleware('throttle:60,1')->name('cart.store');
Route::patch('/cart/{line}', [CartController::class, 'update'])->where('line', '[0-9]+-[a-f0-9]{8}')->name('cart.update');
Route::delete('/cart/{line}', [CartController::class, 'destroy'])->where('line', '[0-9]+-[a-f0-9]{8}')->name('cart.destroy');
Route::middleware('auth')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout');
    Route::post('/checkout/shipping-quote', [CheckoutController::class, 'quote'])->middleware('throttle:60,1')->name('checkout.quote');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
    Route::get('/checkout/pay/{order}', [PaymentController::class, 'pay'])->name('checkout.pay');
    Route::post('/checkout/pay/{order}/verify', [PaymentController::class, 'verify'])->middleware('throttle:20,1')->name('checkout.verify');
    Route::post('/checkout/pay/{order}/failed', [PaymentController::class, 'failed'])->name('checkout.failed');
});

// Razorpay server-to-server events (signature-checked; CSRF exempt in bootstrap/app.php).
Route::post('/razorpay/webhook', [PaymentController::class, 'webhook'])->middleware('throttle:120,1')->name('razorpay.webhook');

// Admin panel.
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'create'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'store'])->middleware('throttle:10,1')->name('login.store');

    // auth:admin also makes "admin" the active guard, so auth()->user() and the gate use the admin sign-in.
    Route::middleware(['auth:admin', 'can:access-admin'])->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'destroy'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::resource('orders', Admin\OrderController::class)->only(['index', 'show', 'update']);
        Route::post('orders/{order}/refund', [Admin\OrderController::class, 'refund'])->name('orders.refund');
        Route::resource('payments', Admin\PaymentController::class)->only(['index', 'show']);
        Route::resource('payment-links', Admin\PaymentLinkController::class)->only(['index', 'create', 'store']);
        Route::post('payment-links/{paymentLink}/refresh', [Admin\PaymentLinkController::class, 'refresh'])->name('payment-links.refresh');
        Route::post('payment-links/{paymentLink}/cancel', [Admin\PaymentLinkController::class, 'cancel'])->name('payment-links.cancel');
        Route::post('enquiries/{enquiry}/reply', [Admin\EnquiryController::class, 'reply'])->middleware('throttle:20,1')->name('enquiries.reply');
        Route::get('enquiries/{enquiry}/replies/{reply}/files/{index}', [Admin\EnquiryController::class, 'replyDownload'])->whereNumber('index')->name('enquiries.replies.download');
        Route::get('enquiries/{enquiry}/files/{index}', [Admin\EnquiryController::class, 'download'])->whereNumber('index')->name('enquiries.download');
        Route::resource('enquiries', Admin\EnquiryController::class)->only(['index', 'show', 'update', 'destroy']);
        Route::resource('categories', Admin\CategoryController::class)->except('show');
        Route::resource('shipping-rules', Admin\ShippingRuleController::class)->except('show');
        Route::post('shipping-rules/{shipping_rule}/toggle', [Admin\ShippingRuleController::class, 'toggle'])->name('shipping-rules.toggle');
        Route::resource('products', Admin\ProductController::class)->except('show');
        Route::resource('projects', Admin\ProjectController::class)->except('show');
        Route::get('customers', Admin\CustomerController::class)->name('customers.index');
        Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::get('profile', [Admin\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [Admin\ProfileController::class, 'update'])->name('profile.update');
    });
});
