<?php

namespace Tests\Feature;

use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LiveStudioTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => 'test-key', 'services.gemini.fallback_models' => '']);

        $this->site = Site::create(['business_name' => 'Rosy Bakery', 'city' => 'Pune', 'status' => 'generated', 'stage' => 'generated',
            'facts' => ['name' => 'Rosy Bakery', 'phone' => ['9822011111'], 'services' => [['name' => 'Chocolate Cake', 'description' => '', 'price' => '₹450']]],
            'content' => [
                'theme' => ['template' => 'menu', 'palette' => 'ocean', 'font' => 'modern'],
                'hidden' => [],
                'hero' => ['headline' => 'Fresh cakes daily in Pune', 'subheadline' => 'Cakes and breads.', 'cta_text' => 'Order'],
                'about' => ['heading' => 'About', 'body' => 'A neighbourhood bakery.'],
                'services' => ['heading' => 'Menu', 'intro' => '', 'items' => [['name' => 'Chocolate Cake', 'description' => '', 'price' => '₹450']]],
                'highlights' => ['heading' => 'Why us', 'items' => []],
                'gallery' => ['heading' => 'Gallery', 'images' => [], 'hero' => null],
                'contact' => ['heading' => 'Visit', 'blurb' => '', 'phones' => ['9822011111'], 'emails' => [], 'address' => null, 'hours' => null, 'show_map' => false, 'show_missing' => true],
                'seo' => ['title' => 'Rosy Bakery', 'description' => ''],
            ],
        ]);
    }

    private function aiReturns(array $payload): void
    {
        Http::fake(fn () => Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode($payload)]]]]]]));
    }

    private function ask(string $instruction)
    {
        return $this->postJson("/b/{$this->site->edit_token}/studio", ['instruction' => $instruction])->assertOk();
    }

    public function test_studio_page_renders(): void
    {
        $this->get("/b/{$this->site->edit_token}")->assertOk()->assertSee('Design assistant')->assertSee('Facts we used');
        $this->get("/b/{$this->site->edit_token}/studio")->assertRedirect("/b/{$this->site->edit_token}");
    }

    public function test_applies_theme_text_and_section_changes(): void
    {
        $this->aiReturns(['summary' => 'Switched to green and shortened the headline.', 'operations' => [
            ['op' => 'theme', 'palette' => 'forest', 'template' => 'bold'],
            ['op' => 'set', 'path' => 'hero.headline', 'value' => 'Fresh cakes'],
            ['op' => 'hide', 'section' => 'gallery'],
        ], 'needs_info' => '']);

        $this->ask('Make it green, bold layout, shorter headline, hide gallery')
            ->assertJson(['status' => 'applied', 'applied' => 3]);

        $c = $this->site->refresh()->content;
        $this->assertSame('forest', $c['theme']['palette']);
        $this->assertSame('bold', $c['theme']['template']);
        $this->assertSame('Fresh cakes', $c['hero']['headline']);
        $this->assertContains('gallery', $c['hidden']);
    }

    public function test_never_accepts_prices_or_contacts_the_owner_did_not_type(): void
    {
        $this->aiReturns(['summary' => 'Updated.', 'operations' => [
            ['op' => 'set_item', 'index' => 0, 'field' => 'price', 'value' => '₹999'],          // invented
            ['op' => 'set_contact', 'field' => 'hours', 'value' => 'Mon–Sun 8am–11pm'],       // invented
            ['op' => 'set', 'path' => 'facts.phone', 'value' => '123'],                       // not whitelisted
        ], 'needs_info' => 'What are your opening hours?']);

        $res = $this->ask('Make the menu look more premium');
        $res->assertJson(['status' => 'failed', 'applied' => 0, 'needs_info' => 'What are your opening hours?']);
        $this->assertCount(3, $res->json('rejected'));
        $this->assertSame('₹450', $this->site->refresh()->content['services']['items'][0]['price']);
    }

    public function test_accepts_facts_the_owner_typed(): void
    {
        $this->aiReturns(['summary' => 'Added your hours and new price.', 'operations' => [
            ['op' => 'set_item', 'index' => 0, 'field' => 'price', 'value' => '₹500'],
            ['op' => 'set_contact', 'field' => 'hours', 'value' => '9am to 9pm every day'],
            ['op' => 'add_item', 'name' => 'Red Velvet Cake', 'price' => '₹550'],
        ]]);

        $this->ask('Chocolate cake is now 500. We are open 9am to 9pm every day. Add Red Velvet Cake for 550.')
            ->assertJson(['status' => 'applied', 'applied' => 3]);

        $c = $this->site->refresh()->content;
        $this->assertSame('₹500', $c['services']['items'][0]['price']);
        $this->assertSame('9am to 9pm every day', $c['contact']['hours']);
        $this->assertSame('Red Velvet Cake', $c['services']['items'][1]['name']);
    }

    public function test_look_and_feel_switches_instantly_without_ai(): void
    {
        Http::fake(); // any AI call would be recorded

        $this->postJson("/b/{$this->site->edit_token}/theme", ['palette' => 'berry'])->assertJson(['ok' => true]);
        $this->postJson("/b/{$this->site->edit_token}/theme", ['template' => 'classic', 'font' => 'serif'])->assertOk();

        $theme = $this->site->refresh()->content['theme'];
        $this->assertSame(['template' => 'classic', 'palette' => 'berry', 'font' => 'serif'], $theme);
        Http::assertNothingSent();

        $this->postJson("/b/{$this->site->edit_token}/theme", ['palette' => 'rainbow'])->assertStatus(422);
        $this->get("/b/{$this->site->edit_token}")->assertSee('Look &amp; feel', false)->assertSee('Claret');
    }

    public function test_undo_restores_previous_version(): void
    {
        $this->aiReturns(['summary' => 'Done', 'operations' => [['op' => 'set', 'path' => 'hero.headline', 'value' => 'New headline']]]);
        $this->ask('Change the headline');
        $this->assertSame('New headline', $this->site->refresh()->content['hero']['headline']);

        $this->postJson("/b/{$this->site->edit_token}/studio/undo")->assertJson(['ok' => true]);
        $this->assertSame('Fresh cakes daily in Pune', $this->site->refresh()->content['hero']['headline']);
        $this->assertSame('undone', $this->site->changeRequests()->first()->status);
    }

    public function test_ai_outage_keeps_site_unchanged(): void
    {
        Http::fake(fn () => Http::response(['error' => ['message' => 'down']], 503));
        $this->ask('Make it green')->assertJson(['status' => 'failed']);
        $this->assertSame('ocean', $this->site->refresh()->content['theme']['palette']);
    }
}
