<?php

namespace Tests\Feature;

use App\Mail\SiteMail;
use App\Models\Enquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Admin → Enquiries: reply to the customer by email from the admin panel. */
class EnquiryReplyTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create(['name' => 'Artform Admin']);
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    private function enquiry(): Enquiry
    {
        return Enquiry::query()->create(['name' => 'Ravi Kumar', 'email' => 'ravi@example.test', 'phone' => '9876543210', 'subject' => '3D Printing', 'message' => 'Please quote for 10 brackets.', 'status' => 'new']);
    }

    public function test_admin_replies_by_email_with_a_quotation(): void
    {
        Mail::fake();
        Storage::fake('local');
        $enquiry = $this->enquiry();
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->get("/admin/enquiries/{$enquiry->id}")->assertOk()->assertSee('Replies to Ravi Kumar')->assertSee('Send reply');

        $this->post("/admin/enquiries/{$enquiry->id}/reply", [
            'reply_subject' => 'Re: your 3D Printing enquiry — Artform 3Di',
            'reply_body' => "Thank you for your enquiry.\nThe price for 10 brackets is ₹2,500.",
            'reply_status' => 'quoted',
            'reply_files' => [UploadedFile::fake()->create('Quotation.pdf', 120, 'application/pdf')],
        ])->assertRedirect()->assertSessionHas('status');

        Mail::assertSent(SiteMail::class, function (SiteMail $mail) {
            return $mail->template === 'enquiry-reply'
                && $mail->hasTo('ravi@example.test')
                && $mail->hasReplyTo('artform3di@gmail.com')
                && $mail->envelope()->subject === 'Re: your 3D Printing enquiry — Artform 3Di'
                && count($mail->files) === 1 && $mail->files[0]['name'] === 'Quotation.pdf';
        });

        $reply = $enquiry->replies()->sole();
        $this->assertSame($admin->id, $reply->user_id);
        Storage::disk('local')->assertExists($reply->attachments[0]['path']);
        $this->assertSame('quoted', $enquiry->fresh()->status);

        // The history shows on the enquiry page, and the file can be downloaded by admins only.
        $this->get("/admin/enquiries/{$enquiry->id}")->assertSee('The price for 10 brackets is ₹2,500.')->assertSee('Quotation.pdf')->assertSee('by Artform Admin');
        $this->get(route('admin.enquiries.replies.download', [$enquiry, $reply, 0]))->assertOk()->assertDownload('Quotation.pdf');
    }

    public function test_reply_files_are_admin_only(): void
    {
        Storage::fake('local');
        $enquiry = $this->enquiry();
        $reply = $enquiry->replies()->create(['subject' => 'Re', 'body' => 'Quote attached', 'attachments' => [['path' => 'enquiries/replies/q.pdf', 'name' => 'Quotation.pdf', 'size' => 10]]]);
        Storage::disk('local')->put('enquiries/replies/q.pdf', 'pdf');

        $this->get(route('admin.enquiries.replies.download', [$enquiry, $reply, 0]))->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get(route('admin.enquiries.replies.download', [$enquiry, $reply, 0]))->assertRedirect('/admin/login');
    }

    public function test_customer_sees_the_reply_in_my_quotes_and_gets_a_notification(): void
    {
        Mail::fake();
        $customer = User::factory()->create(['email' => 'ravi@example.test']);
        $enquiry = $this->enquiry();

        $this->actingAs($this->admin(), 'admin')->post("/admin/enquiries/{$enquiry->id}/reply", [
            'reply_subject' => 'Re: your enquiry', 'reply_body' => 'We can make these in PETG.',
        ])->assertRedirect();

        $this->assertSame(1, $customer->fresh()->unreadNotifications()->count());
        $this->actingAs($customer)->get('/account')->assertSee('Reply from Artform 3Di')->assertSee('We can make these in PETG.');
    }

    public function test_reply_needs_a_message_and_safe_files(): void
    {
        Mail::fake();
        $enquiry = $this->enquiry();

        $this->actingAs($this->admin(), 'admin')->post("/admin/enquiries/{$enquiry->id}/reply", [
            'reply_subject' => 'Re', 'reply_body' => '', 'reply_files' => [UploadedFile::fake()->create('virus.exe', 5)],
        ])->assertSessionHasErrors(['reply_body', 'reply_files.0']);

        Mail::assertNothingSent();
        $this->assertSame(0, $enquiry->replies()->count());
    }

    public function test_failed_email_is_reported_and_not_saved(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('Connection could not be established'));
        $enquiry = $this->enquiry();

        $this->actingAs($this->admin(), 'admin')->post("/admin/enquiries/{$enquiry->id}/reply", [
            'reply_subject' => 'Re', 'reply_body' => 'Hello there',
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertSame(0, $enquiry->replies()->count());
        $this->assertSame('new', $enquiry->fresh()->status);
    }
}
