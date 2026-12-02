{{-- Floating WhatsApp button shown on every page (number from Admin → Settings). --}}
@if ($whatsapp = \App\Support\Contact::whatsappUrl())
    <a href="{{ $whatsapp }}?text={{ rawurlencode('Hi Artform 3Di, I have an enquiry.') }}" target="_blank" rel="noopener"
       class="fixed right-4 bottom-4 z-[65] flex h-14 w-14 [.has-tabbar_&]:bottom-[calc(5rem+env(safe-area-inset-bottom))] lg:[.has-tabbar_&]:bottom-6 items-center justify-center rounded-full bg-ink text-brass-soft shadow-2xl ring-1 ring-brass/40 transition hover:scale-105 hover:bg-graphite sm:right-6 sm:bottom-6"
       aria-label="Chat with us on WhatsApp" title="Chat on WhatsApp" data-no-transition>
        <svg viewBox="0 0 24 24" class="h-7 w-7" fill="currentColor" aria-hidden="true"><path d="M12.04 2a9.9 9.9 0 0 0-8.5 15l-1.4 5 5.1-1.3A9.9 9.9 0 1 0 12.04 2Zm0 18.1a8.2 8.2 0 0 1-4.2-1.15l-.3-.18-3.04.8.81-2.96-.2-.31a8.2 8.2 0 1 1 6.93 3.8Zm4.5-6.14c-.25-.12-1.46-.72-1.69-.8-.23-.08-.39-.12-.56.12-.16.25-.64.8-.78.97-.14.16-.29.18-.54.06a6.7 6.7 0 0 1-3.32-2.9c-.25-.43.25-.4.71-1.33.08-.16.04-.3-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.4-.41-.56-.42h-.48a.92.92 0 0 0-.66.31 2.8 2.8 0 0 0-.87 2.07 4.86 4.86 0 0 0 1.02 2.58 11.1 11.1 0 0 0 4.25 3.75c1.58.68 2.2.74 2.99.62.48-.07 1.46-.6 1.67-1.18.2-.58.2-1.08.14-1.18-.06-.1-.22-.16-.47-.29Z"/></svg>
    </a>
@endif
