<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->unsignedTinyInteger('billing_day')->default(1); // day of month a period starts
            $table->string('status')->default('active'); // active, archived
            $table->text('internal_notes')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('employee')->after('email'); // founder, employee, client
            $table->json('job_roles')->nullable()->after('role'); // content_creator, social_media_manager, ...
            $table->foreignId('client_id')->nullable()->after('job_roles')->constrained()->nullOnDelete();
            $table->string('timezone')->default('Asia/Beirut')->after('client_id');
        });

        Schema::create('client_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unique(['client_id', 'user_id']);
        });

        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('platform'); // instagram, tiktok, facebook, linkedin, youtube, x, other
            $table->string('handle');
            $table->string('label')->nullable();
            $table->timestamps();
        });

        Schema::create('agreements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['client_id', 'version']);
        });

        Schema::create('agreement_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agreement_id')->constrained()->cascadeOnDelete();
            $table->string('service_type'); // social_media_management, content_creation, ...
            $table->string('label');
            $table->string('unit'); // hours, videos, photos, posts, stories, calendars, other
            $table->decimal('min_quantity', 8, 2)->nullable(); // null + null max = unlimited
            $table->decimal('max_quantity', 8, 2)->nullable();
            $table->string('frequency')->default('monthly');
            $table->foreignId('social_account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('content_format')->nullable(); // feed_post, carousel, reel, tiktok, story
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('counting_rule')->nullable();
            $table->boolean('requires_approval')->default(true);
            $table->string('revision_policy')->nullable();
            $table->boolean('rollover_allowed')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('billing_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agreement_id')->constrained();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status')->default('open'); // open, closed
            $table->timestamps();
            $table->unique(['client_id', 'starts_on']);
        });

        // Snapshot of agreement targets for a period, so later agreement edits never rewrite history.
        Schema::create('period_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agreement_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('service_type');
            $table->string('label');
            $table->string('unit');
            $table->decimal('min_quantity', 8, 2)->nullable();
            $table->decimal('max_quantity', 8, 2)->nullable();
            $table->foreignId('social_account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('content_format')->nullable();
            $table->decimal('rollover_quantity', 8, 2)->default(0);
            $table->decimal('adjustment', 8, 2)->default(0); // founder-approved change
            $table->string('adjustment_note')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('shoots', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('billing_period_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('creator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('shoot_date');
            $table->string('location')->nullable();
            $table->string('topic');
            $table->text('objective')->nullable();
            $table->dateTime('scheduled_start')->nullable();
            $table->dateTime('scheduled_end')->nullable();
            $table->dateTime('actual_start')->nullable();
            $table->dateTime('actual_end')->nullable();
            $table->unsignedInteger('actual_minutes')->nullable();
            $table->string('status')->default('scheduled'); // scheduled, logged, approved, cancelled
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->text('content_description')->nullable();
            $table->unsignedInteger('photos_delivered')->default(0);
            $table->text('remaining_editing')->nullable();
            $table->string('media_link')->nullable();
            $table->text('internal_notes')->nullable();
            $table->string('google_event_id')->nullable();
            $table->timestamps();
        });

        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('billing_period_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('shoot_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('parent_asset_id')->nullable()->constrained('assets')->nullOnDelete(); // revision of
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind'); // raw_clip, photo_set, edited_video, design, story_visual, other
            $table->string('title');
            $table->string('url')->nullable();
            $table->string('preview_url')->nullable();
            $table->string('status')->default('draft'); // draft, internal_review, awaiting_client, changes_requested, approved
            $table->string('visibility')->default('internal'); // internal, client
            $table->dateTime('approved_at')->nullable();
            $table->text('internal_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('social_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('billing_period_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('format'); // feed_post, carousel, reel, tiktok, story
            $table->text('caption')->nullable();
            $table->string('preview_url')->nullable();
            $table->text('work_performed')->nullable();
            $table->string('campaign')->nullable();
            $table->dateTime('scheduled_at')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->string('status')->default('planned'); // planned, scheduled, published
            $table->string('live_link')->nullable();
            $table->timestamps();
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('client_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('service_type')->nullable();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('priority')->default('normal'); // low, normal, high, urgent
            $table->dateTime('start_at')->nullable();
            $table->dateTime('due_at')->nullable();
            $table->unsignedInteger('estimated_minutes')->nullable();
            $table->string('status')->default('todo');
            $table->text('internal_notes')->nullable();
            $table->string('reference_link')->nullable();
            $table->foreignId('shoot_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('publication_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('agreement_item_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('completed_at')->nullable();
            $table->string('google_event_id')->nullable();
            $table->timestamps();
        });

        Schema::create('client_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type'); // extra_shoot, event_coverage, urgent_post, extra_edit, other
            $table->text('description');
            $table->date('desired_date')->nullable();
            $table->string('classification')->default('new'); // new, included, additional_charge, pending_discussion, approved, declined
            $table->text('founder_note')->nullable();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('feedback', function (Blueprint $table) {
            $table->id();
            $table->morphs('subject');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action'); // comment, approved, changes_requested, submitted
            $table->text('body')->nullable();
            $table->boolean('is_internal')->default(false);
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('subject');
            $table->string('action');
            $table->json('changes')->nullable();
            $table->timestamps();
        });

        // Public website inquiries (lead capture for the CRM).
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('company')->nullable();
            $table->string('phone')->nullable();
            $table->json('services')->nullable();
            $table->text('message');
            $table->string('status')->default('new'); // new, contacted, proposal, won, lost
            $table->text('internal_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['inquiries', 'activity_logs', 'feedback', 'client_requests', 'tasks', 'publications', 'assets', 'shoots',
            'period_targets', 'billing_periods', 'agreement_items', 'agreements', 'social_accounts', 'client_user'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_id');
            $table->dropColumn(['role', 'job_roles', 'timezone']);
        });
        Schema::dropIfExists('clients');
    }
};
