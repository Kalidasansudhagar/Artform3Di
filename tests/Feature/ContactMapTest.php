<?php

namespace Tests\Feature;

use App\Support\Contact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_page_shows_the_google_map(): void
    {
        $this->get('/contact')->assertOk()->assertSee('<iframe src="https://www.google.com/maps/embed?pb=', false)->assertSee('Get directions');
    }

    public function test_only_google_map_embeds_are_accepted(): void
    {
        $code = '<iframe src="https://www.google.com/maps/embed?pb=!1m18" width="600" height="450"></iframe>';
        $this->assertSame('https://www.google.com/maps/embed?pb=!1m18', Contact::mapEmbedUrl($code));
        $this->assertSame('https://www.google.com/maps/embed?pb=x', Contact::mapEmbedUrl('https://www.google.com/maps/embed?pb=x'));
        $this->assertNull(Contact::mapEmbedUrl('<iframe src="https://evil.example/maps/embed?x"></iframe>'));
        $this->assertNull(Contact::mapEmbedUrl('javascript:alert(1)'));

        config(['artform.contact.map_embed' => '']);
        $this->get('/contact')->assertOk()->assertDontSee('<iframe', false)->assertSee('Open in Google Maps');
    }
}
