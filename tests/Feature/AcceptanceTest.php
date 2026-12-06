<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Client;
use App\Models\ClientRequest;
use App\Models\Publication;
use App\Models\Shoot;
use App\Models\SocialAccount;
use App\Models\Task;
use App\Models\User;
use App\Services\AgreementManager;
use App\Services\DeliverableCounter;
use App\Services\PeriodManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** The "core acceptance tests" from page 15 of the development brief. */
class AcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private User $founder;
    private User $creator;
    private Client $client;
    private Client $other;
    private SocialAccount $ig1;
    private SocialAccount $ig2;
    private SocialAccount $tiktok;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-10 12:00:00');

        $this->founder = User::factory()->create(['role' => 'founder']);
        $this->creator = User::factory()->create(['role' => 'employee', 'job_roles' => ['content_creator']]);
        $this->client = Client::create(['name' => 'Client B', 'slug' => 'client-b', 'billing_day' => 1]);
        $this->other = Client::create(['name' => 'Client A', 'slug' => 'client-a', 'billing_day' => 1]);
        $this->client->team()->attach($this->creator);

        $this->ig1 = $this->client->socialAccounts()->create(['platform' => 'instagram', 'handle' => 'b1']);
        $this->ig2 = $this->client->socialAccounts()->create(['platform' => 'instagram', 'handle' => 'b2']);
        $this->tiktok = $this->client->socialAccounts()->create(['platform' => 'tiktok', 'handle' => 'b3']);

        $this->actingAs($this->founder);
        app(AgreementManager::class)->saveVersion($this->client, [
            ['service_type' => 'content_creation', 'label' => 'Shooting time', 'unit' => 'hours', 'min_quantity' => 32, 'max_quantity' => 32, 'rollover_allowed' => true],
            ['service_type' => 'content_editing', 'label' => 'Video edits', 'unit' => 'videos', 'min_quantity' => 8, 'max_quantity' => 10],
            ['service_type' => 'content_creation', 'label' => 'Photography', 'unit' => 'photos', 'min_quantity' => null, 'max_quantity' => null],
            ['service_type' => 'social_media_management', 'label' => 'IG 1 posts', 'unit' => 'posts', 'min_quantity' => 12, 'max_quantity' => 12, 'social_account_id' => $this->ig1->id],
            ['service_type' => 'social_media_management', 'label' => 'IG 2 posts', 'unit' => 'posts', 'min_quantity' => 8, 'max_quantity' => 8, 'social_account_id' => $this->ig2->id],
            ['service_type' => 'social_media_management', 'label' => 'TikToks', 'unit' => 'posts', 'min_quantity' => 8, 'max_quantity' => 8, 'social_account_id' => $this->tiktok->id],
        ], '2026-12-01');
        app(AgreementManager::class)->saveVersion($this->other, [
            ['service_type' => 'social_media_management', 'label' => 'Posts', 'unit' => 'posts', 'min_quantity' => 12, 'max_quantity' => 12],
        ], '2026-12-01');
    }

    private function row(string $label, ?Client $client = null): array
    {
        $period = app(PeriodManager::class)->periodFor($client ?? $this->client);

        return collect(app(DeliverableCounter::class)->progress($period))->firstWhere('label', $label);
    }

    private function clientUser(Client $client): User
    {
        return User::factory()->create(['role' => 'client', 'client_id' => $client->id]);
    }

    public function test_an_approved_four_hour_shoot_deducts_exactly_four_hours()
    {
        $this->assertEquals(0, $this->row('Shooting time')['used']);

        // Employee logs a 4-hour shoot (one entry)
        $this->actingAs($this->creator)->post(route('work.shoots.store'), [
            'client_id' => $this->client->id, 'shoot_date' => '2026-12-10', 'topic' => 'Product shoot',
            'scheduled_start' => '10:00', 'scheduled_end' => '15:00', 'actual_start' => '10:00', 'actual_end' => '14:00',
            'photos_delivered' => 16, 'log' => true,
        ])->assertRedirect();
        $shoot = Shoot::firstOrFail();
        $this->assertSame('logged', $shoot->status);
        $this->assertSame(240, $shoot->actual_minutes);

        // Not counted until approved
        $this->assertEquals(0, $this->row('Shooting time')['used']);

        // Employees cannot approve their own logs
        $this->actingAs($this->creator)->post(route('admin.shoots.approve', $shoot))->assertForbidden();

        $this->actingAs($this->founder)->post(route('admin.shoots.approve', $shoot))->assertRedirect();
        $row = $this->row('Shooting time');
        $this->assertEquals(4, $row['used']);
        $this->assertEquals(28, $row['remaining']);
        $this->assertEquals(16, $this->row('Photography')['used']);
        $this->assertTrue($this->row('Photography')['unlimited']);
    }

    public function test_cross_posting_does_not_duplicate_edit_counts()
    {
        $edit1 = Asset::create(['client_id' => $this->client->id, 'kind' => 'edited_video', 'title' => 'Reel 1', 'status' => 'internal_review']);
        $edit2 = Asset::create(['client_id' => $this->client->id, 'kind' => 'edited_video', 'title' => 'Reel 2', 'status' => 'internal_review']);
        $this->actingAs($this->founder)->post(route('admin.assets.review', $edit1), ['decision' => 'approve']);
        $this->actingAs($this->founder)->post(route('admin.assets.review', $edit2), ['decision' => 'approve']);

        // A revision of an approved edit never counts as another edit
        Asset::create(['client_id' => $this->client->id, 'kind' => 'edited_video', 'title' => 'Reel 1 v2', 'status' => 'approved', 'parent_asset_id' => $edit1->id, 'billing_period_id' => $edit1->fresh()->billing_period_id]);

        // Reel 1 published on all three accounts in a single entry
        $this->actingAs($this->creator)->post(route('work.publications.store'), [
            'client_id' => $this->client->id, 'social_account_id' => $this->ig1->id, 'asset_id' => $edit1->id, 'format' => 'reel',
            'status' => 'published', 'cross_post_account_ids' => [$this->ig2->id, $this->tiktok->id],
        ])->assertRedirect();

        $this->assertSame(3, Publication::count());
        $this->assertEquals(2, $this->row('Video edits')['used']);
        $this->assertEquals(1, $this->row('IG 1 posts')['used']);
        $this->assertEquals(1, $this->row('IG 2 posts')['used']);
        $this->assertEquals(1, $this->row('TikToks')['used']);
        $this->assertEquals(6, $this->row('Video edits')['remaining_to_min']);
    }

    public function test_month_renewal_and_agreement_changes_preserve_history()
    {
        $period = app(PeriodManager::class)->periodFor($this->client);
        Shoot::create(['client_id' => $this->client->id, 'billing_period_id' => $period->id, 'shoot_date' => '2026-12-05', 'topic' => 'x', 'actual_minutes' => 600, 'status' => 'approved']);

        // Agreement changes from January: 40 hours
        app(AgreementManager::class)->saveVersion($this->client, [
            ['service_type' => 'content_creation', 'label' => 'Shooting time', 'unit' => 'hours', 'min_quantity' => 40, 'max_quantity' => 40, 'rollover_allowed' => true],
        ], '2027-01-01', 'Upgrade');

        // December keeps its original snapshot
        $this->assertEquals(32, $period->fresh()->targets()->where('unit', 'hours')->first()->min_quantity);
        $this->assertSame(6, $period->fresh()->targets()->count());

        // Renewal on Jan 1 closes December and opens January
        Carbon::setTestNow('2027-01-01 00:15:00');
        $this->artisan('periods:renew')->assertSuccessful();

        $this->assertSame('closed', $period->fresh()->status);
        $jan = $this->client->periods()->first();
        $this->assertSame('2027-01-01', $jan->starts_on->toDateString());
        $target = $jan->targets()->where('unit', 'hours')->first();
        $this->assertEquals(40, $target->min_quantity);
        $this->assertEquals(22, $target->rollover_quantity, '32 - 10 used = 22 unused hours roll over (allowed by agreement)');
        $this->assertSame(2, $this->client->agreements()->count());

        // December's numbers are unchanged
        $dec = collect(app(DeliverableCounter::class)->progress($period->fresh()))->firstWhere('unit', 'hours');
        $this->assertEquals(10, $dec['used']);
        $this->assertEquals(32, $dec['max']);
    }

    public function test_a_client_cannot_view_another_clients_records()
    {
        $otherShoot = Shoot::create(['client_id' => $this->other->id, 'shoot_date' => '2026-12-05', 'topic' => 'Secret', 'status' => 'approved', 'actual_minutes' => 60]);
        $otherAsset = Asset::create(['client_id' => $this->other->id, 'kind' => 'edited_video', 'title' => 'Other reel', 'status' => 'awaiting_client', 'visibility' => 'client']);
        $otherPeriod = app(PeriodManager::class)->periodFor($this->other);

        $me = $this->clientUser($this->client);
        $this->actingAs($me)->get(route('portal.shoots.show', $otherShoot->reference))->assertNotFound();
        $this->actingAs($me)->get(route('portal.reports.show', $otherPeriod))->assertNotFound();
        $this->actingAs($me)->get(route('portal.overview', ['period' => $otherPeriod->id]))->assertNotFound();
        $this->actingAs($me)->post(route('portal.approvals.decide', $otherAsset), ['decision' => 'approved'])->assertNotFound();
        $this->actingAs($me)->post(route('feedback.store'), ['subject_type' => 'asset', 'subject_id' => $otherAsset->id, 'body' => 'hi'])->assertForbidden();
        $this->assertSame('awaiting_client', $otherAsset->fresh()->status);

        $this->actingAs($me)->get(route('portal.approvals.index'))->assertDontSee('Other reel');

        // Clients cannot reach staff areas
        $this->actingAs($me)->get(route('work.today'))->assertForbidden();
        $this->actingAs($me)->get(route('admin.overview'))->assertForbidden();
    }

    public function test_employees_only_see_their_assigned_clients()
    {
        $otherShoot = Shoot::create(['client_id' => $this->other->id, 'shoot_date' => '2026-12-05', 'topic' => 'Not mine']);
        $this->actingAs($this->creator)->get(route('work.shoots.show', $otherShoot))->assertForbidden();
        $this->actingAs($this->creator)->get(route('work.shoots.index'))->assertDontSee('Not mine');
        $this->actingAs($this->creator)->post(route('work.shoots.store'), ['client_id' => $this->other->id, 'shoot_date' => '2026-12-11', 'topic' => 'x'])->assertForbidden();
        $this->actingAs($this->creator)->get(route('admin.overview'))->assertForbidden();
    }

    public function test_internal_notes_never_appear_in_client_views()
    {
        $period = app(PeriodManager::class)->periodFor($this->client);
        $shoot = Shoot::create(['client_id' => $this->client->id, 'billing_period_id' => $period->id, 'shoot_date' => '2026-12-05', 'topic' => 'Lifestyle',
            'status' => 'approved', 'actual_minutes' => 120, 'internal_notes' => 'INTERNAL-SHOOT-NOTE']);
        $asset = Asset::create(['client_id' => $this->client->id, 'shoot_id' => $shoot->id, 'kind' => 'edited_video', 'title' => 'Reel', 'status' => 'awaiting_client',
            'visibility' => 'client', 'internal_notes' => 'INTERNAL-ASSET-NOTE']);
        $asset->feedback()->create(['user_id' => $this->founder->id, 'action' => 'comment', 'body' => 'INTERNAL-FEEDBACK', 'is_internal' => true]);
        Asset::create(['client_id' => $this->client->id, 'shoot_id' => $shoot->id, 'kind' => 'raw_clip', 'title' => 'INTERNAL-RAW-CLIP', 'visibility' => 'internal']);
        $this->client->update(['internal_notes' => 'INTERNAL-CLIENT-NOTE']);

        $me = $this->clientUser($this->client);
        $pages = [
            route('portal.overview'), route('portal.approvals.index'), route('portal.requests.index'),
            route('portal.shoots.show', $shoot->reference), route('portal.reports.show', $period),
        ];
        foreach ($pages as $url) {
            $res = $this->actingAs($me)->get($url)->assertOk();
            foreach (['INTERNAL-SHOOT-NOTE', 'INTERNAL-ASSET-NOTE', 'INTERNAL-FEEDBACK', 'INTERNAL-RAW-CLIP', 'INTERNAL-CLIENT-NOTE', 'internal_notes'] as $secret) {
                $res->assertDontSee($secret, false);
            }
        }
    }

    public function test_out_of_scope_requests_only_become_tasks_after_founder_approval()
    {
        $me = $this->clientUser($this->client);
        $this->actingAs($me)->post(route('portal.requests.store'), ['type' => 'event_coverage', 'description' => 'Cover our launch'])->assertRedirect();
        $req = ClientRequest::firstOrFail();
        $this->assertSame(0, Task::count());

        $this->actingAs($this->founder)->put(route('admin.requests.update', $req), ['classification' => 'pending_discussion']);
        $this->assertSame(0, Task::count());

        $this->actingAs($this->founder)->put(route('admin.requests.update', $req), ['classification' => 'approved', 'assigned_user_id' => $this->creator->id]);
        $this->assertSame(1, Task::count());
        $this->assertSame($this->creator->id, Task::first()->assigned_user_id);
    }

    public function test_approval_workflow_hands_off_to_social_media_manager()
    {
        $smm = User::factory()->create(['role' => 'employee', 'job_roles' => ['social_media_manager']]);
        $this->client->team()->attach($smm);
        $task = Task::create(['title' => 'Edit reel', 'client_id' => $this->client->id, 'assigned_user_id' => $this->creator->id]);

        $this->actingAs($this->creator)->post(route('work.assets.store'), [
            'client_id' => $this->client->id, 'kind' => 'edited_video', 'title' => 'Reel', 'submit' => true, 'task_id' => $task->id,
        ])->assertRedirect();
        $asset = Asset::firstOrFail();
        $this->assertSame('internal_review', $task->fresh()->status);

        $this->actingAs($this->founder)->post(route('admin.assets.review', $asset), ['decision' => 'send_to_client']);
        $this->assertSame('awaiting_client', $task->fresh()->status);

        $me = $this->clientUser($this->client);
        $this->actingAs($me)->post(route('portal.approvals.decide', $asset), ['decision' => 'changes_requested', 'body' => 'Shorter please']);
        $this->assertSame('revisions', $task->fresh()->status);

        $asset->update(['status' => 'awaiting_client']);
        $this->actingAs($me)->post(route('portal.approvals.decide', $asset), ['decision' => 'approved']);
        $this->assertSame('completed', $task->fresh()->status);
        $this->assertEquals(1, $this->row('Video edits')['used']);

        $handoff = Task::where('service_type', 'social_media_management')->first();
        $this->assertNotNull($handoff);
        $this->assertSame($smm->id, $handoff->assigned_user_id);
        $this->assertSame($asset->id, $handoff->asset_id);
    }

    public function test_approved_shoots_are_locked_for_employees_and_corrections_are_audited()
    {
        $shoot = Shoot::create(['client_id' => $this->client->id, 'creator_id' => $this->creator->id, 'shoot_date' => '2026-12-05', 'topic' => 'x', 'status' => 'approved', 'actual_minutes' => 240]);
        $payload = ['client_id' => $this->client->id, 'shoot_date' => '2026-12-05', 'topic' => 'x', 'actual_start' => '10:00', 'actual_end' => '16:00'];
        $this->actingAs($this->creator)->put(route('work.shoots.update', $shoot), $payload)->assertForbidden();
        $this->actingAs($this->founder)->put(route('work.shoots.update', $shoot), $payload)->assertRedirect();
        $this->assertSame(360, $shoot->fresh()->actual_minutes);
        $this->assertDatabaseHas('activity_logs', ['action' => 'shoot.corrected', 'subject_id' => $shoot->id]);
    }

    public function test_public_inquiries_become_leads()
    {
        auth()->logout();
        $this->post(route('inquiries.store'), ['name' => 'Ana', 'email' => 'ana@example.com', 'message' => 'Hello', 'services' => ['content_creation']])->assertRedirect();
        $this->assertDatabaseHas('inquiries', ['email' => 'ana@example.com', 'status' => 'new']);
        // Honeypot blocks bots
        $this->post(route('inquiries.store'), ['name' => 'Bot', 'email' => 'bot@example.com', 'message' => 'spam', 'website' => 'x'])->assertSessionHasErrors('website');
    }

    public function test_public_registration_is_disabled()
    {
        auth()->logout();
        $this->get('/register')->assertNotFound();
    }
}
