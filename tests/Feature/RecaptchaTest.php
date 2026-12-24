<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RecaptchaTest extends TestCase
{
    use RefreshDatabase;

    private array $enquiry = [
        'name' => 'Priya', 'email' => 'priya@example.test', 'subject' => '3D Printing',
        'message' => 'A small bracket for a lamp, about 10 pieces.',
    ];

    private function keys(): void
    {
        config(['services.recaptcha.site_key' => 'site-key', 'services.recaptcha.secret_key' => 'secret-key', 'services.recaptcha.min_score' => 0.5]);
    }

    private function google(array $answer): void
    {
        Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::response($answer)]);
    }

    public function test_forms_work_without_keys_and_show_no_recaptcha(): void
    {
        Mail::fake();
        $this->get('/contact')->assertOk()->assertDontSee('data-recaptcha', false)->assertDontSee('Protected by reCAPTCHA');
        $this->postJson('/enquiries', $this->enquiry)->assertOk();
        $this->assertSame(1, Enquiry::count());
    }

    public function test_a_person_with_a_good_score_gets_through(): void
    {
        Mail::fake();
        $this->keys();
        $this->google(['success' => true, 'action' => 'enquiry', 'score' => 0.9]);

        $this->get('/contact')->assertSee('data-recaptcha="site-key"', false)->assertSee('Protected by reCAPTCHA');
        $this->postJson('/enquiries', $this->enquiry + ['recaptcha_token' => 'tok'])->assertOk();
        $this->assertSame(1, Enquiry::count());
        Http::assertSent(fn ($request) => $request['secret'] === 'secret-key' && $request['response'] === 'tok');
    }

    public function test_bots_low_scores_and_missing_tokens_are_blocked(): void
    {
        Mail::fake();
        $this->keys();

        $this->google(['success' => true, 'action' => 'enquiry', 'score' => 0.1]);
        $this->postJson('/enquiries', $this->enquiry + ['recaptcha_token' => 'tok'])->assertStatus(422)->assertJsonValidationErrors('recaptcha');

        $this->postJson('/enquiries', $this->enquiry)->assertStatus(422)->assertJsonValidationErrors('recaptcha');

        $this->assertSame(0, Enquiry::count());
        Mail::assertNothingSent();
    }

    public function test_a_token_for_another_action_is_rejected(): void
    {
        $this->keys();
        $this->google(['success' => true, 'action' => 'login', 'score' => 0.9]);
        $this->postJson('/enquiries', $this->enquiry + ['recaptcha_token' => 'tok'])->assertStatus(422);
    }
}
