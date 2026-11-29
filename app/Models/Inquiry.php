<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A message sent from the "Tell us what you need" form on the Visit store page. */
class Inquiry extends Model
{
    protected $fillable = ['topic', 'name', 'phone', 'laptop', 'message', 'is_handled', 'notified_via'];

    protected $casts = ['is_handled' => 'bool'];

    /** wa.me link to reply to the customer (Pakistani numbers like 0349… become 92349…). */
    public function getReplyUrlAttribute(): string
    {
        $n = preg_replace('/\D/', '', $this->phone);
        if (str_starts_with($n, '00')) {
            $n = substr($n, 2);
        } elseif (str_starts_with($n, '0')) {
            $n = '92'.substr($n, 1);
        }

        return 'https://wa.me/'.$n.'?text='.rawurlencode("Hi {$this->name}, this is Zass Computers about your {$this->topic} enquiry.");
    }
}
