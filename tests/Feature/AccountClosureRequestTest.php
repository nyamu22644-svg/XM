<?php

namespace Tests\Feature;

use App\Models\ForexAccount;
use App\Models\ForexAccountClosureRequest;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AccountClosureRequestTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->unsignedTinyInteger('status')->default(1);
            $table->unsignedTinyInteger('kyc')->default(0);
            $table->timestamps();
        });

        Schema::create('forex_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('forex_schema_id')->nullable();
            $table->string('account_name')->nullable();
            $table->string('login')->nullable();
            $table->string('account_type')->default('real');
            $table->string('trading_platform')->nullable();
            $table->string('group')->nullable();
            $table->string('currency')->nullable();
            $table->decimal('leverage', 10, 2)->default(100);
            $table->decimal('balance', 16, 2)->default(0);
            $table->decimal('credit', 16, 2)->default(0);
            $table->decimal('equity', 16, 2)->default(0);
            $table->decimal('free_margin', 16, 2)->default(0);
            $table->string('status')->default('ongoing');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('forex_account_closure_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('forex_account_id');
            $table->string('status', 24)->default('pending');
            $table->string('reason', 500)->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        $this->withoutMiddleware();
    }

    public function test_closure_request_stays_pending_and_duplicate_requests_are_rejected(): void
    {
        $user = $this->createUser('owner@example.test');
        $account = $this->createAccount($user);

        $this->actingAs($user)
            ->post(route('user.account-management.close-request', $account->id), [
                'confirm_closure' => '1',
                'reason' => 'I no longer need this account.',
            ])
            ->assertRedirect(route('user.account-management.show', $account->id));

        $this->assertDatabaseHas('forex_account_closure_requests', [
            'user_id' => $user->id,
            'forex_account_id' => $account->id,
            'status' => 'pending',
            'reason' => 'I no longer need this account.',
        ]);
        $this->assertSame('ongoing', $account->fresh()->status);

        $this->post(route('user.account-management.close-request', $account->id), [
            'confirm_closure' => '1',
        ])->assertSessionHasErrors('closure');

        $this->assertSame(1, ForexAccountClosureRequest::count());
    }

    public function test_a_user_cannot_request_closure_for_another_users_account(): void
    {
        $owner = $this->createUser('account-owner@example.test');
        $otherUser = $this->createUser('other-user@example.test');
        $account = $this->createAccount($owner);

        $this->actingAs($otherUser)
            ->post(route('user.account-management.close-request', $account->id), [
                'confirm_closure' => '1',
            ])
            ->assertNotFound();

        $this->assertSame(0, ForexAccountClosureRequest::count());
        $this->assertSame('ongoing', $account->fresh()->status);
    }

    private function createUser(string $email): User
    {
        return User::create([
            'first_name' => 'Account',
            'last_name' => 'Owner',
            'email' => $email,
            'password' => bcrypt('password'),
            'status' => 1,
        ]);
    }

    private function createAccount(User $user): ForexAccount
    {
        return ForexAccount::create([
            'user_id' => $user->id,
            'account_name' => 'XM Standard',
            'login' => (string) random_int(10000000, 99999999),
            'account_type' => 'real',
            'status' => 'ongoing',
            'leverage' => 100,
            'balance' => 0,
            'credit' => 0,
            'equity' => 0,
            'free_margin' => 0,
        ]);
    }
}
