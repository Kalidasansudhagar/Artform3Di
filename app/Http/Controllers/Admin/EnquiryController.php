<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\SiteMail;
use App\Models\Enquiry;
use App\Models\EnquiryReply;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;
use Throwable;

class EnquiryController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $search = trim($request->string('q')->toString());

        $enquiries = Enquiry::query()
            ->when(array_key_exists($status, Enquiry::STATUSES), fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('subject', 'like', "%{$search}%")))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.enquiries.index', [
            'enquiries' => $enquiries,
            'status' => $status,
            'search' => $search,
            'counts' => Enquiry::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(Enquiry $enquiry): View
    {
        return view('admin.enquiries.show', ['enquiry' => $enquiry->load('replies.sender', 'product')]);
    }

    public function update(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Enquiry::STATUSES))],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $statusChanged = $data['status'] !== $enquiry->status;
        $enquiry->update($data);
        if ($statusChanged) {
            \App\Support\Notify::enquiryStatus($enquiry);
        }

        return back()->with('status', 'Enquiry updated.');
    }

    /**
     * Email a reply to the customer (optionally with a quotation or other files),
     * keep it in the enquiry's history and optionally move the status on.
     */
    public function reply(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $data = $request->validate([
            'reply_subject' => ['required', 'string', 'max:190'],
            'reply_body' => ['required', 'string', 'min:2', 'max:10000'],
            'reply_status' => ['nullable', Rule::in(array_keys(Enquiry::STATUSES))],
            'reply_files' => ['nullable', 'array', 'max:3'],
            'reply_files.*' => ['file', 'max:10240', 'extensions:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,zip'],
        ], [
            'reply_files.*.max' => 'Each file must be 10 MB or smaller.',
            'reply_files.*.extensions' => 'Allowed files: PDF, JPG, PNG, WEBP, Word, Excel or ZIP.',
        ]);

        $files = [];
        foreach ($request->file('reply_files', []) as $file) {
            $files[] = [
                'path' => $file->storeAs('enquiries/replies/'.now()->format('Y/m'), Str::random(32).'.'.strtolower($file->getClientOriginalExtension()), 'local'),
                'name' => Str::limit(preg_replace('/[^\w.\- ()]+/u', '_', $file->getClientOriginalName()), 150, ''),
                'size' => $file->getSize(),
            ];
        }

        try {
            Mail::to($enquiry->email, $enquiry->name)->send(new SiteMail(
                'enquiry-reply',
                $data['reply_subject'],
                ['enquiry' => $enquiry, 'body' => $data['reply_body'], 'attachmentCount' => count($files)],
                Notify::businessAddress(),
                $files,
            ));
        } catch (Throwable $e) {
            report($e);
            Storage::disk('local')->delete(array_column($files, 'path'));

            return back()->withInput()->with('error', 'The email could not be sent: '.Str::limit($e->getMessage(), 160).' Check the mail settings (Settings → Connections).');
        }

        $enquiry->replies()->create([
            'user_id' => $request->user()->id,
            'subject' => $data['reply_subject'],
            'body' => $data['reply_body'],
            'attachments' => $files ?: null,
        ]);

        $newStatus = $data['reply_status'] ?? null;
        if ($newStatus && $newStatus !== $enquiry->status) {
            $enquiry->update(['status' => $newStatus]);
            Notify::enquiryStatus($enquiry);
        } else {
            Notify::enquiryReplied($enquiry);
        }

        return back()->with('status', "Reply sent to {$enquiry->email}.");
    }

    /** Download a file attached to one of our replies. */
    public function replyDownload(Enquiry $enquiry, EnquiryReply $reply, int $index): StreamedResponse
    {
        abort_unless($reply->enquiry_id === $enquiry->id, 404);
        $file = $reply->attachments[$index] ?? abort(404);
        abort_unless(Storage::disk('local')->exists($file['path']), 404);

        return Storage::disk('local')->download($file['path'], $file['name']);
    }

    /** Download an attached file (stored privately, admins only). */
    public function download(Enquiry $enquiry, int $index): StreamedResponse
    {
        $file = $enquiry->attachments[$index] ?? abort(404);
        abort_unless(Storage::disk('local')->exists($file['path']), 404);

        return Storage::disk('local')->download($file['path'], $file['name']);
    }

    public function destroy(Enquiry $enquiry): RedirectResponse
    {
        Storage::disk('local')->delete(array_column($enquiry->attachments ?? [], 'path'));
        foreach ($enquiry->replies as $reply) {
            Storage::disk('local')->delete(array_column($reply->attachments ?? [], 'path'));
        }
        $enquiry->delete();

        return redirect()->route('admin.enquiries.index')->with('status', 'Enquiry deleted.');
    }
}
