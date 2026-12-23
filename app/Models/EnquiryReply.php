<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A reply emailed to the customer from Admin → Enquiries. */
#[Fillable(['enquiry_id', 'user_id', 'subject', 'body', 'attachments'])]
class EnquiryReply extends Model
{
    protected function casts(): array
    {
        return ['attachments' => 'array'];
    }

    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
