<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Client;
use App\Models\ClientRequest;
use App\Models\Inquiry;
use App\Models\Publication;
use App\Models\Shoot;
use App\Models\Task;
use App\Models\User;
use App\Services\AgreementManager;
use App\Services\PeriodManager;
use Illuminate\Database\Seeder;

/**
 * Demo data mirroring the brief's illustrative wireframes. All figures are fictional.
 * Every demo account uses the password "password".
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $mk = fn (array $a) => User::create([...$a, 'password' => 'password', 'email_verified_at' => now()]);

        $founder = $mk(['name' => 'Founder', 'email' => 'founder@lemunpeel.test', 'role' => 'founder']);
        $creator = $mk(['name' => 'Maya (Content Creator)', 'email' => 'creator@lemunpeel.test', 'role' => 'employee', 'job_roles' => ['content_creator', 'editor']]);
        $smm = $mk(['name' => 'Karim (Social Media)', 'email' => 'social@lemunpeel.test', 'role' => 'employee', 'job_roles' => ['social_media_manager', 'designer']]);
        auth()->login($founder);

        $a = Client::create(['name' => 'Client 01', 'slug' => 'client-01', 'contact_name' => 'Client One', 'billing_day' => 1]);
        $b = Client::create(['name' => 'Client 02', 'slug' => 'client-02', 'contact_name' => 'Client Two', 'billing_day' => 1]);
        $mk(['name' => 'Client 01 Portal', 'email' => 'client1@lemunpeel.test', 'role' => 'client', 'client_id' => $a->id]);
        $mk(['name' => 'Client 02 Portal', 'email' => 'client2@lemunpeel.test', 'role' => 'client', 'client_id' => $b->id]);

        $a->team()->sync([$smm->id]);
        $b->team()->sync([$creator->id, $smm->id]);

        $aIg = $a->socialAccounts()->create(['platform' => 'instagram', 'handle' => 'client01', 'label' => 'Instagram']);
        $b1 = $b->socialAccounts()->create(['platform' => 'instagram', 'handle' => 'client02', 'label' => 'Account 01 · Instagram']);
        $b2 = $b->socialAccounts()->create(['platform' => 'instagram', 'handle' => 'client02.studio', 'label' => 'Account 02 · Instagram']);
        $b3 = $b->socialAccounts()->create(['platform' => 'tiktok', 'handle' => 'client02', 'label' => 'Account 03 · TikTok']);

        $start = now()->startOfMonth()->toDateString();
        $agreements = app(AgreementManager::class);
        $agreements->saveVersion($a, [
            ['service_type' => 'social_media_management', 'label' => 'Instagram posts', 'unit' => 'posts', 'min_quantity' => 12, 'max_quantity' => 12, 'social_account_id' => $aIg->id, 'assigned_user_id' => $smm->id, 'rollover_allowed' => false, 'requires_approval' => true],
            ['service_type' => 'social_media_management', 'label' => 'Instagram stories', 'unit' => 'stories', 'min_quantity' => 20, 'max_quantity' => 20, 'social_account_id' => $aIg->id, 'assigned_user_id' => $smm->id, 'rollover_allowed' => false, 'requires_approval' => false],
            ['service_type' => 'social_media_management', 'label' => 'Content calendar', 'unit' => 'calendars', 'min_quantity' => 1, 'max_quantity' => 1, 'assigned_user_id' => $smm->id, 'rollover_allowed' => false, 'requires_approval' => true],
        ], $start, 'Instagram management');

        $agreements->saveVersion($b, [
            ['service_type' => 'content_creation', 'label' => 'Shooting time', 'unit' => 'hours', 'min_quantity' => 32, 'max_quantity' => 32, 'assigned_user_id' => $creator->id, 'counting_rule' => 'Actual approved duration counts against the allowance', 'rollover_allowed' => true, 'requires_approval' => true],
            ['service_type' => 'content_editing', 'label' => 'Video edits', 'unit' => 'videos', 'min_quantity' => 8, 'max_quantity' => 10, 'assigned_user_id' => $creator->id, 'counting_rule' => 'Unique approved edits; revisions and cross-posts do not count', 'rollover_allowed' => false, 'requires_approval' => true],
            ['service_type' => 'content_creation', 'label' => 'Photography', 'unit' => 'photos', 'min_quantity' => null, 'max_quantity' => null, 'assigned_user_id' => $creator->id, 'counting_rule' => 'Unlimited, delivered count recorded', 'rollover_allowed' => false, 'requires_approval' => false],
            ['service_type' => 'social_media_management', 'label' => 'Account 01 posts', 'unit' => 'posts', 'min_quantity' => 12, 'max_quantity' => 12, 'social_account_id' => $b1->id, 'assigned_user_id' => $smm->id, 'rollover_allowed' => false, 'requires_approval' => true],
            ['service_type' => 'social_media_management', 'label' => 'Account 02 posts', 'unit' => 'posts', 'min_quantity' => 8, 'max_quantity' => 8, 'social_account_id' => $b2->id, 'assigned_user_id' => $smm->id, 'rollover_allowed' => false, 'requires_approval' => true],
            ['service_type' => 'social_media_management', 'label' => 'Account 03 TikToks', 'unit' => 'posts', 'min_quantity' => 8, 'max_quantity' => 8, 'social_account_id' => $b3->id, 'content_format' => 'tiktok', 'assigned_user_id' => $smm->id, 'rollover_allowed' => false, 'requires_approval' => true],
        ], $start, 'Multi-account social media management + content creation');

        $periods = app(PeriodManager::class);
        $pa = $periods->periodFor($a);
        $pb = $periods->periodFor($b);

        // Client 02 shoots (approved ones count against the 32h allowance)
        $shootData = [
            [2, 'Product content shoot', 4.5, 16, 2],
            [3, 'Educational content', 5, 12, 2],
            [4, 'Lifestyle content', 4, 20, 1],
            [5, 'Campaign content', 5, 16, 1],
        ];
        $edits = [];
        foreach ($shootData as [$day, $topic, $hours, $photos, $videos]) {
            $date = now()->startOfMonth()->addDays($day - 1);
            $s = Shoot::create([
                'client_id' => $b->id, 'billing_period_id' => $pb->id, 'creator_id' => $creator->id, 'shoot_date' => $date,
                'location' => 'Studio, Beirut', 'topic' => $topic, 'objective' => "Capture $topic for the month's content plan",
                'scheduled_start' => $date->copy()->setTime(10, 0), 'scheduled_end' => $date->copy()->setTime(15, 0),
                'actual_start' => $date->copy()->setTime(10, 0), 'actual_end' => $date->copy()->setTime(10, 0)->addMinutes((int) ($hours * 60)),
                'actual_minutes' => (int) ($hours * 60), 'status' => 'approved', 'approved_by' => $founder->id, 'approved_at' => $date->copy()->setTime(19, 0),
                'content_description' => "Raw scenes and stills for $topic.", 'photos_delivered' => $photos,
                'internal_notes' => 'Internal: client was 20 min late.', 'media_link' => 'https://drive.example.com/folder',
            ]);
            Asset::create(['client_id' => $b->id, 'shoot_id' => $s->id, 'kind' => 'photo_set', 'title' => "$topic — photos", 'status' => 'approved', 'visibility' => 'client', 'billing_period_id' => $pb->id, 'approved_at' => $date, 'created_by' => $creator->id]);
            for ($i = 1; $i <= $videos; $i++) {
                $edits[] = Asset::create(['client_id' => $b->id, 'shoot_id' => $s->id, 'kind' => 'edited_video', 'title' => "$topic — reel $i", 'status' => 'approved', 'visibility' => 'client', 'billing_period_id' => $pb->id, 'approved_at' => $date->copy()->addDay(), 'created_by' => $creator->id, 'url' => 'https://drive.example.com/reel']);
            }
        }
        $upcoming = Shoot::create(['client_id' => $b->id, 'billing_period_id' => $pb->id, 'creator_id' => $creator->id, 'shoot_date' => today()->addDays(2), 'topic' => 'New collection shoot', 'location' => 'Client store',
            'scheduled_start' => today()->addDays(2)->setTime(14, 0), 'scheduled_end' => today()->addDays(2)->setTime(17, 0)]);

        // Publications: Client 02 per wireframe (9/12, 6/8, 5/8). Cross-posting one reel to all accounts.
        $publish = function ($client, $account, $format, $n, $period, $asset = null, $offset = 0) use ($smm) {
            for ($i = 0; $i < $n; $i++) {
                Publication::create(['client_id' => $client->id, 'social_account_id' => $account->id, 'billing_period_id' => $period->id, 'asset_id' => $asset?->id,
                    'format' => $format, 'caption' => 'Caption copy for this post ✨', 'work_performed' => 'Caption copywriting, cover design', 'status' => 'published',
                    'published_at' => now()->startOfMonth()->addDays(($i + $offset) % 5)->setTime(18, 0), 'live_link' => 'https://instagram.com/p/example', 'created_by' => $smm->id]);
            }
        };
        $publish($b, $b1, 'reel', 1, $pb, $edits[0]);
        $publish($b, $b2, 'reel', 1, $pb, $edits[0]);
        $publish($b, $b3, 'tiktok', 1, $pb, $edits[0]);
        $publish($b, $b1, 'feed_post', 8, $pb);
        $publish($b, $b2, 'carousel', 5, $pb);
        $publish($b, $b3, 'tiktok', 4, $pb, null, 1);
        $publish($b, $b1, 'story', 10, $pb);
        $publish($a, $aIg, 'feed_post', 9, $pa);
        $publish($a, $aIg, 'story', 14, $pa);

        // Awaiting client approval + internal review
        Asset::create(['client_id' => $b->id, 'shoot_id' => $upcoming->id - 1, 'kind' => 'edited_video', 'title' => 'Campaign content — teaser', 'status' => 'awaiting_client', 'visibility' => 'client', 'created_by' => $creator->id, 'url' => 'https://drive.example.com/teaser', 'internal_notes' => 'Internal: music license pending']);
        Asset::create(['client_id' => $a->id, 'kind' => 'design', 'title' => 'December content calendar', 'status' => 'internal_review', 'created_by' => $smm->id, 'url' => 'https://drive.example.com/calendar']);

        // Today's tasks (employee wireframe)
        $t = fn ($h1, $m1, $h2, $m2) => [today()->setTime($h1, $m1), today()->setTime($h2, $m2)];
        foreach ([
            ['Edit two product reels', $b, $creator, $t(9, 0, 11, 0), 'content_editing', 'in_progress'],
            ['Prepare Instagram content calendar', $a, $smm, $t(11, 0, 12, 30), 'social_media_management', 'todo'],
            ['Write captions for upcoming posts', $a, $smm, $t(13, 0, 14, 0), 'social_media_management', 'todo'],
            ['Content creation shoot', $b, $creator, $t(14, 0, 17, 0), 'content_creation', 'todo'],
            ['Upload and organize footage', $b, $creator, $t(17, 0, 17, 30), 'content_creation', 'todo'],
            ['Review last week’s analytics', $a, $smm, [today()->subDays(2)->setTime(10, 0), today()->subDays(1)->setTime(18, 0)], 'social_media_management', 'todo'],
        ] as [$title, $client, $user, [$s, $e], $svc, $status]) {
            Task::create(['title' => $title, 'client_id' => $client->id, 'assigned_user_id' => $user->id, 'created_by' => $founder->id, 'start_at' => $s, 'due_at' => $e,
                'estimated_minutes' => $s->diffInMinutes($e), 'service_type' => $svc, 'status' => $status, 'priority' => 'normal', 'internal_notes' => 'Internal note: keep brand tone playful.']);
        }

        ClientRequest::create(['client_id' => $b->id, 'type' => 'event_coverage', 'description' => 'Cover our store opening event on the 20th (approx. 3 hours).', 'desired_date' => today()->addDays(14)]);
        Inquiry::create(['name' => 'Sample Lead', 'email' => 'lead@example.com', 'company' => 'Sample Café', 'services' => ['social_media_management', 'content_creation'], 'message' => 'We would like a quote for monthly Instagram and reels.']);

        auth()->logout();
    }
}
