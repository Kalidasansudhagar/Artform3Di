<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Models\Order;
use App\Models\User;
use App\Support\Catalog;
use App\Support\Notify;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Customer accounts: sign in, register, sign out and the My Account dashboard
 * (orders, wishlist, saved address, details and password).
 *
 * The sign-in and register forms post with fetch (see authForm in alpine.js) and
 * get JSON back; plain form posts are redirected instead.
 */
class AccountController extends Controller
{
    public function login(): View
    {
        return view('frontend.account.login');
    }

    public function authenticate(Request $request): JsonResponse|RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Five failed attempts per email + IP locks sign-in for a minute.
        $key = 'customer-login:'.Str::lower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many attempts. Please try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        // Customer accounts only — the admin signs in separately at /admin/login.
        if (! Auth::guard('web')->attempt([...$credentials, 'is_admin' => false], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'These details don’t match an account. Check your email and password.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return $this->redirectTo($request, redirect()->intended(route('account'))->getTargetUrl());
    }

    public function register(): View
    {
        return view('frontend.account.register');
    }

    public function storeRegistration(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[+\d\s()-]{7,}$/'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'terms' => ['accepted'],
        ], [
            'email.unique' => 'An account with this email already exists. Try signing in instead.',
            'terms.accepted' => 'Please accept the terms to continue.',
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => Str::lower($data['email']),
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
        ]);

        Auth::guard('web')->login($user, true);
        $request->session()->regenerate();

        return $this->redirectTo($request, redirect()->intended(route('account'))->getTargetUrl());
    }

    public function logout(Request $request): RedirectResponse
    {
        // Only the customer sign-in ends; an admin signed in to /admin stays signed in.
        Auth::guard('web')->logout();
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function forgotPassword(): View
    {
        return view('frontend.account.forgot-password');
    }

    /** Emails a reset link. Always answers the same way, so it never reveals which emails have accounts. */
    public function sendResetLink(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $status = PasswordBroker::sendResetLink(['email' => Str::lower($data['email'])]);
        if ($status === PasswordBroker::RESET_THROTTLED) {
            throw ValidationException::withMessages(['email' => 'Please wait a minute before asking for another link.']);
        }

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('notice', 'If an account exists for that email, a reset link is on its way.');
    }

    public function resetPassword(Request $request, ?string $token = null): View
    {
        return view('frontend.account.reset-password', ['token' => $token, 'email' => $request->string('email')->toString()]);
    }

    public function updateForgottenPassword(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $status = PasswordBroker::reset(
            ['email' => Str::lower($data['email']), 'token' => $data['token'], 'password' => $data['password'], 'password_confirmation' => $request->input('password_confirmation')],
            fn (User $user, string $password) => $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save(),
        );

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'This reset link is invalid or has expired. Please ask for a new one.']);
        }

        return $this->redirectTo($request, route('login'));
    }

    public function dashboard(Request $request): View
    {
        $products = Catalog::products();

        return view('frontend.account.dashboard', [
            'user' => $request->user(),
            // Quote requests sent with the same email, so customers can follow them here.
            'enquiries' => Enquiry::query()->with(['product', 'replies'])->where('email', $request->user()->email)->latest()->get(),
            'notifications' => $request->user()->notifications()->latest()->take(50)->get(),
            // Every payment and attempt for this customer's orders (online, cash on delivery, refunds).
            'payments' => \App\Models\Payment::query()->with('order')
                ->whereHas('order', fn ($q) => $q->where('user_id', $request->user()->id))
                ->latest('id')->take(50)->get(),
            'orders' => $request->user()->orders()->with('items')->get(),
            'suggestions' => $products->take(3),
            // Wishlist slugs are kept in the browser; the dashboard looks them up in this list.
            'wishlistProducts' => $products->map(fn ($p) => [
                'slug' => $p['slug'], 'name' => $p['name'], 'url' => $p['url'], 'image_url' => $p['image_url'],
                'price_label' => $p['price_label'], 'category_name' => $p['category_name'],
            ])->values(),
        ]);
    }

    public function order(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        return view('frontend.account.order', ['order' => $order->load('items', 'payments')]);
    }

    /** Opens a notification: marks it read and goes to the page it is about. */
    public function openNotification(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();

        return redirect($item->data['url'] ?? route('account').'#notifications');
    }

    public function readNotifications(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return redirect(route('account').'#notifications');
    }

    /** Customer asks to cancel before production; the business reviews it (and refunds) in Admin → Orders. */
    public function cancelOrder(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        if (! $order->canRequestCancellation()) {
            return back()->with('notice', 'This order can no longer be cancelled online — please contact us.');
        }

        $data = $request->validate(['reason' => ['nullable', 'string', 'max:1000']]);
        $order->update(['cancellation_reason' => $data['reason'] ?? null, 'cancel_requested_at' => now()]);
        Notify::cancellationRequested($order);
        Notify::cancellationReceived($order);

        return back()->with('notice', 'Your cancellation request has been sent. We will confirm it shortly.');
    }

    public function updateDetails(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validateWithBag('details', [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[+\d\s()-]{7,}$/'],
        ]);

        $user->update(['name' => $data['name'], 'email' => Str::lower($data['email']), 'phone' => $data['phone'] ?? null]);

        return redirect(route('account').'#details')->with('notice', 'Your details have been saved.');
    }

    /** Add a new address, or edit one (address_id). The first address becomes the default. */
    public function saveAddress(Request $request): RedirectResponse
    {
        $user = $request->user();
        $address = self::validateAddress($request, 'address');
        $id = $request->string('address_id')->toString();
        $list = $user->savedAddresses();

        if ($id !== '') {
            $index = collect($list)->search(fn ($a) => $a['id'] === $id);
            abort_if($index === false, 404);
            $list[$index] = ['id' => $id] + $address;
            $message = 'Address updated.';
        } else {
            if (count($list) >= User::MAX_ADDRESSES) {
                return redirect(route('account').'#addresses')->with('notice', 'You can save up to '.User::MAX_ADDRESSES.' addresses. Delete one to add another.');
            }
            $entry = ['id' => Str::lower(Str::random(10))] + $address;
            $list = $request->boolean('make_default') || $list === [] ? array_merge([$entry], $list) : array_merge($list, [$entry]);
            $message = 'Address added.';
        }

        $user->storeAddresses($list);

        return redirect(route('account').'#addresses')->with('notice', $message);
    }

    /** Older form: replaces the default address. */
    public function updateAddress(Request $request): RedirectResponse
    {
        $user = $request->user();
        $address = self::validateAddress($request, 'address');
        $list = $user->savedAddresses();
        $list[0] = ['id' => $list[0]['id'] ?? Str::lower(Str::random(10))] + $address;
        $user->storeAddresses($list);

        return redirect(route('account').'#addresses')->with('notice', 'Your delivery address has been saved.');
    }

    public function defaultAddress(Request $request, string $id): RedirectResponse
    {
        $list = $request->user()->savedAddresses();
        $index = collect($list)->search(fn ($a) => $a['id'] === $id);
        abort_if($index === false, 404);
        $entry = $list[$index];
        unset($list[$index]);
        $request->user()->storeAddresses(array_merge([$entry], array_values($list)));

        return redirect(route('account').'#addresses')->with('notice', 'Default address changed.');
    }

    public function deleteAddress(Request $request, string $id): RedirectResponse
    {
        $list = $request->user()->savedAddresses();
        $remaining = array_values(array_filter($list, fn ($a) => $a['id'] !== $id));
        abort_if(count($remaining) === count($list), 404);
        $request->user()->storeAddresses($remaining);

        return redirect(route('account').'#addresses')->with('notice', 'Address deleted.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], ['current_password.current_password' => 'Your current password is incorrect.']);

        $request->user()->update(['password' => Hash::make($data['password'])]);

        return redirect(route('account').'#details')->with('notice', 'Your password has been updated.');
    }

    /** Delivery address rules, shared with checkout. */
    public static function validateAddress(Request $request, string $bag = 'default'): array
    {
        // "tamil nadu" → "Tamil Nadu", so state shipping rules match exactly.
        if ($state = \App\Support\IndianStates::canonical($request->input('state'))) {
            $request->merge(['state' => $state]);
        }
        // "600 042" → "600042".
        if (is_string($request->input('postcode'))) {
            $request->merge(['postcode' => preg_replace('/\s+/', '', $request->input('postcode'))]);
        }

        return $request->validateWithBag($bag, [
            'label' => ['nullable', 'string', 'max:40'],
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[+\d\s()-]{7,}$/'],
            'line1' => ['required', 'string', 'max:190'],
            'line2' => ['nullable', 'string', 'max:190'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['required', 'string', Rule::in(\App\Support\IndianStates::ALL)],
            'postcode' => ['required', 'regex:/^[1-9]\d{5}$/'],
        ], [
            'phone.regex' => 'Please enter a valid phone number.',
            'postcode.regex' => 'Please enter a 6-digit PIN code.',
            'state.in' => 'Please choose your state from the list.',
        ]);
    }

    private function redirectTo(Request $request, string $url): JsonResponse|RedirectResponse
    {
        return $request->expectsJson() ? response()->json(['redirect' => $url]) : redirect($url);
    }
}
