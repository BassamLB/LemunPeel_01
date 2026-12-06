<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_each_role_lands_on_its_own_dashboard()
    {
        $this->actingAs(User::factory()->create(['role' => 'founder']))->get('/dashboard')->assertRedirect(route('admin.overview'));
        $this->actingAs(User::factory()->create(['role' => 'employee']))->get('/dashboard')->assertRedirect(route('work.today'));
        $client = Client::create(['name' => 'C', 'slug' => 'c']);
        $this->actingAs(User::factory()->create(['role' => 'client', 'client_id' => $client->id]))->get('/dashboard')->assertRedirect(route('portal.overview'));
    }

    public function test_every_dashboard_page_renders()
    {
        $this->seed();
        $founder = User::where('email', 'founder@lemunpeel.test')->first();
        foreach (['admin.overview', 'admin.clients.index', 'admin.team.index', 'admin.reviews.index', 'admin.requests.index', 'admin.leads.index', 'admin.activity',
            'work.today', 'work.tasks.index', 'work.shoots.index', 'work.content.index'] as $name) {
            $this->actingAs($founder)->get(route($name))->assertOk();
        }
        $this->actingAs($founder)->get(route('admin.clients.show', Client::first()))->assertOk();

        $employee = User::where('email', 'creator@lemunpeel.test')->first();
        foreach (['work.today', 'work.tasks.index', 'work.shoots.index', 'work.content.index'] as $name) {
            $this->actingAs($employee)->get(route($name))->assertOk();
        }

        $client = User::where('email', 'client2@lemunpeel.test')->first();
        foreach (['portal.overview', 'portal.approvals.index', 'portal.requests.index'] as $name) {
            $this->actingAs($client)->get(route($name))->assertOk();
        }
        $period = $client->client->periods()->first();
        $this->actingAs($client)->get(route('portal.reports.show', $period))->assertOk();
        $shoot = $client->client->shoots()->first();
        $this->actingAs($client)->get(route('portal.shoots.show', $shoot->reference))->assertOk();
        $this->get('/')->assertOk();
    }
}
