<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Models\Product;
use App\Support\Notify;
use App\Support\Recaptcha;
use App\Support\Services;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Receives the website's quote / enquiry forms, stores any attached files
 * privately (storage/app/private/enquiries — admin download only), saves the
 * enquiry for Admin → Enquiries and emails the business and the customer.
 */
class EnquiryController extends Controller
{
    public const FILE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'stl', 'step', 'stp', 'obj', '3mf', 'dxf', 'zip'];

    public function store(Request $request): JsonResponse
    {
        // Honeypot: real visitors never see or fill the "website" field.
        if ($request->filled('website')) {
            return response()->json(['ok' => true]);
        }

        // Google reCAPTCHA v3 (invisible). Checked before anything is saved or emailed.
        if (! Recaptcha::passes($request->string('recaptcha_token')->toString(), 'enquiry', $request->ip())) {
            return response()->json([
                'message' => 'We could not confirm you are a person.',
                'errors' => ['recaptcha' => ['We could not confirm you are a person. Please try again, or call / WhatsApp us.']],
            ], 422);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[+\d\s()-]{7,}$/'],
            'subject' => ['required', 'string', Rule::in(Services::ENQUIRY_TYPES)],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'quantity' => ['nullable', 'string', 'max:60'],
            'dimensions' => ['nullable', 'string', 'max:120'],
            'material' => ['nullable', 'string', 'max:120'],
            'timeline' => ['nullable', 'string', 'max:120'],
            'product' => ['nullable', 'string', 'max:190'],
            'files' => ['nullable', 'array', 'max:5'],
            'files.*' => ['file', 'max:20480', 'extensions:'.implode(',', self::FILE_EXTENSIONS)],
        ], [
            'subject.required' => 'Please choose an enquiry type.',
            'subject.in' => 'Please choose an enquiry type.',
            'message.min' => 'Please describe your project and how the part will be used.',
            'files.max' => 'Please attach up to 5 files.',
            'files.*.max' => 'Each file must be 20 MB or smaller.',
            'files.*.extensions' => 'Allowed files: JPG, PNG, WEBP, PDF, STL, STEP, OBJ, 3MF, DXF or ZIP.',
        ]);

        $attachments = [];
        foreach ($request->file('files', []) as $file) {
            $extension = strtolower($file->getClientOriginalExtension());
            $attachments[] = [
                'path' => $file->storeAs('enquiries/'.now()->format('Y/m'), Str::random(32).'.'.$extension, 'local'),
                'name' => Str::limit(preg_replace('/[^\w.\- ()]+/u', '_', $file->getClientOriginalName()), 150, ''),
                'size' => $file->getSize(),
            ];
        }

        $enquiry = Enquiry::query()->create([
            ...collect($data)->except(['files', 'product'])->all(),
            'product_id' => $data['product'] ?? null ? Product::query()->where('slug', $data['product'])->value('id') : null,
            'attachments' => $attachments ?: null,
            'status' => 'new',
        ]);

        Notify::enquiry($enquiry);

        return response()->json(['ok' => true]);
    }
}
