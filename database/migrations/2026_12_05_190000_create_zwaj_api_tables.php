<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();
        $this->dropLegacyTables();
        $this->prepareUsers();

        Schema::dropIfExists('profile_reports');
        Schema::dropIfExists('profile_likes');
        Schema::dropIfExists('marriage_requests');
        Schema::dropIfExists('user_notifications');
        Schema::dropIfExists('password_reset_codes');
        Schema::dropIfExists('profiles');

        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('owner_id');
            $table->string('gender', 10);
            $table->string('display_name');
            $table->unsignedSmallInteger('birth_year');
            $table->string('city');
            $table->string('district')->nullable();
            $table->string('education');
            $table->string('occupation')->nullable();
            $table->string('marital_status');
            $table->string('religiosity');
            $table->text('bio')->nullable();
            $table->text('expectations')->nullable();
            $table->boolean('published')->default(false);
            $table->json('details');
            $table->json('partner_prefs');
            $table->timestamps();

            $table->foreign('owner_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique('owner_id');
            $table->index(['gender', 'published']);
            $table->index('city');
        });

        Schema::create('marriage_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('requester_id');
            $table->unsignedBigInteger('requester_profile_id');
            $table->unsignedInteger('target_user_id');
            $table->unsignedBigInteger('target_profile_id');
            $table->text('message')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamps();

            $table->foreign('requester_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('requester_profile_id')->references('id')->on('profiles')->cascadeOnDelete();
            $table->foreign('target_user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('target_profile_id')->references('id')->on('profiles')->cascadeOnDelete();
            $table->index(['requester_id', 'status']);
        });

        Schema::create('profile_likes', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->unsignedBigInteger('profile_id');
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('profile_id')->references('id')->on('profiles')->cascadeOnDelete();
            $table->unique(['user_id', 'profile_id']);
        });

        Schema::create('profile_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('reporter_id');
            $table->unsignedBigInteger('profile_id');
            $table->string('reason', 500);
            $table->string('status', 20)->default('open');
            $table->timestamps();

            $table->foreign('reporter_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('profile_id')->references('id')->on('profiles')->cascadeOnDelete();
        });

        Schema::create('user_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->string('title');
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::create('password_reset_codes', function (Blueprint $table) {
            $table->id();
            $table->string('email')->index();
            $table->string('code');
            $table->timestamp('expires_at');
            $table->timestamps();
        });

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('password_reset_codes');
        Schema::dropIfExists('user_notifications');
        Schema::dropIfExists('profile_reports');
        Schema::dropIfExists('profile_likes');
        Schema::dropIfExists('marriage_requests');
        Schema::dropIfExists('profiles');
        Schema::enableForeignKeyConstraints();
    }

    private function dropLegacyTables(): void
    {
        $keep = [
            'users',
            'password_reset_tokens',
            'sessions',
            'cache',
            'cache_locks',
            'jobs',
            'job_batches',
            'failed_jobs',
            'personal_access_tokens',
            'migrations',
        ];

        foreach (DB::select('SHOW FULL TABLES') as $row) {
            $values = array_values((array) $row);
            $name = (string) ($values[0] ?? '');
            $type = (string) ($values[1] ?? 'BASE TABLE');

            if ($type !== 'BASE TABLE' || in_array($name, $keep, true) || ! preg_match('/^[A-Za-z0-9_]+$/', $name)) {
                continue;
            }

            Schema::drop($name);
        }
    }

    private function prepareUsers(): void
    {
        if (! Schema::hasColumn('users', 'account_type')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('account_type', 20)->default('man');
            });
        }

        $indexes = collect(DB::select('SHOW INDEX FROM users'));
        $emailUnique = $indexes->contains(fn ($index) => ($index->Column_name ?? null) === 'email' && (int) $index->Non_unique === 0);
        $duplicateEmail = DB::table('users')
            ->select('email')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->groupBy('email')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if (! $emailUnique && ! $duplicateEmail) {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('email');
            });
        }
    }
};
