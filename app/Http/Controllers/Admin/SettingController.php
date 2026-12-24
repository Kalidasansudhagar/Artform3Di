<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Policies;
use App\Support\Razorpay;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        $stored = Setting::values();
        $values = collect(Setting::FIELDS)->map(function ($field, $key) use ($stored) {
            if ($field[1] === 'policy') {
                return ($stored[$key] ?? null) ?: Policies::draft(substr($key, strlen('policy.')));
            }

            return array_key_exists($key, $stored) ? $stored[$key] : config("artform.{$key}");
        })->all();

        return view('admin.settings.edit', [
            'groups' => collect(Setting::FIELDS)->groupBy(fn ($field) => $field[2], preserveKeys: true),
            'values' => $values,
            'razorpay' => Razorpay::enabled(),
            'mailer' => config('mail.default'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = collect(Setting::FIELDS)->mapWithKeys(fn ($field, $key) => [
            $this->input($key) => match ($field[1]) {
                'email' => ['nullable', 'email', 'max:190'],
                'url' => ['nullable', 'url', 'max:500'],
                'number' => ['nullable', 'integer', 'min:0', 'max:1000000'],
                'checkbox' => ['nullable', 'boolean'],
                'policy' => ['nullable', 'string', 'max:30000'],
                'map' => ['nullable', 'string', 'max:3000', function ($attribute, $value, $fail) {
                    if ($value && ! \App\Support\Contact::mapEmbedUrl($value)) {
                        $fail('Paste the embed code from Google Maps (Share → Embed a map).');
                    }
                }],
                default => ['nullable', 'string', 'max:500'],
            },
        ])->all();
        $data = $request->validate($rules);

        foreach (Setting::FIELDS as $key => $field) {
            $value = $data[$this->input($key)] ?? null;
            $value = match ($field[1]) {
                'checkbox' => $request->boolean($this->input($key)) ? '1' : '0',
                // Unchanged draft text is not stored, so the draft keeps following the contact details.
                'policy' => trim((string) $value) === trim(Policies::draft(substr($key, strlen('policy.')))) ? null : $value,
                default => $value,
            };
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        return back()->with('status', 'Settings saved. The website now shows the updated details.');
    }

    /** Form input name for a setting key ("contact.phone" → "contact_phone"). */
    private function input(string $key): string
    {
        return str_replace('.', '_', $key);
    }
}
