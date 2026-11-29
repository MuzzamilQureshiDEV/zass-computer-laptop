<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Support\WhatsApp;
use Illuminate\Http\Request;

/** "Tell us what you need" form on the Visit store page. */
class InquiryController extends Controller
{
    public const TOPICS = ['Laptop advice', 'Upgrade / part fit', 'Order help', 'Trade-in quote', 'Battery & screen', 'Office / bulk order'];

    public function store(Request $request)
    {
        // Bots fill the hidden "website" field; pretend it worked.
        if ($request->filled('website')) {
            return $this->done($request, true);
        }

        $data = $request->validate([
            'topic' => ['required', 'in:'.implode(',', self::TOPICS)],
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^\+?[\d\s\-()]{10,20}$/'],
            'laptop' => ['nullable', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:1500'],
        ], ['phone.regex' => 'Enter a valid phone number, e.g. 0300 1234567.']);

        $inquiry = Inquiry::create($data);

        $via = WhatsApp::notifyShop('New enquiry — '.$data['topic'], [
            'Topic' => $data['topic'],
            'Name' => $data['name'],
            'Phone' => $data['phone'],
            'Laptop' => ($data['laptop'] ?? null) ?: '—',
            'Message' => $data['message'],
        ]);
        $inquiry->update(['notified_via' => $via]);

        return $this->done($request, (bool) $via);
    }

    private function done(Request $request, bool $sent)
    {
        if ($request->wantsJson()) {
            return response()->json(['sent' => $sent]);
        }

        return back()->with('toast', $sent
            ? 'Thanks! Your message is with the shop — we’ll reply on WhatsApp soon.'
            : 'Thanks! We’ve got your message and will reply on WhatsApp soon.');
    }
}
