<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kaheel_portal_customers')) {
            Schema::create('kaheel_portal_customers', function (Blueprint $table) {
                $table->id();
                $table->string('email')->unique();
                $table->string('password');
                $table->string('name');
                $table->string('name_ar')->nullable();
                $table->string('customer_type', 32);
                $table->string('mobile')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        $now = now();
        $accounts = [
            ['email' => 'customer@azure.sa', 'name' => 'Individual customer', 'name_ar' => 'عميل فردي', 'customer_type' => 'individual'],
            ['email' => 'habib@azure.sa', 'name' => 'Mohammad Al Habib customer', 'name_ar' => 'عميل محمد الحبيب', 'customer_type' => 'habib'],
            ['email' => 'company@azure.sa', 'name' => 'Company officer', 'name_ar' => 'مسؤول شركات', 'customer_type' => 'company'],
        ];
        foreach ($accounts as $row) {
            $exists = DB::table('kaheel_portal_customers')->where('email', $row['email'])->exists();
            if ($exists) {
                continue;
            }
            DB::table('kaheel_portal_customers')->insert($row + [
                'password' => Hash::make('KaheelDemo#2026!'),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('kaheel_customer_sessions', function (Blueprint $table) {
            if (! Schema::hasColumn('kaheel_customer_sessions', 'customer_type')) {
                $table->string('customer_type', 32)->nullable()->after('username');
            }
            if (! Schema::hasColumn('kaheel_customer_sessions', 'portal_customer_id')) {
                $table->unsignedBigInteger('portal_customer_id')->nullable()->after('bricks_user_id');
            }
        });

        Schema::table('kaheel_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('kaheel_orders', 'customer_type')) {
                $table->string('customer_type', 32)->default('owner')->after('username');
            }
            if (! Schema::hasColumn('kaheel_orders', 'portal_customer_id')) {
                $table->unsignedBigInteger('portal_customer_id')->nullable()->after('bricks_user_id');
            }
            if (! Schema::hasColumn('kaheel_orders', 'city')) {
                $table->string('city')->nullable()->after('compound_meta');
            }
            if (! Schema::hasColumn('kaheel_orders', 'customer_notes')) {
                $table->text('customer_notes')->nullable()->after('city');
            }
        });

        $this->nullable('kaheel_orders', 'bricks_user_id', 'BIGINT UNSIGNED NULL');
        $this->nullable('kaheel_orders', 'package_code', 'VARCHAR(255) NULL');
        $this->nullable('kaheel_orders', 'package_name_ar', 'VARCHAR(255) NULL');
        $this->nullable('kaheel_orders', 'package_name_en', 'VARCHAR(255) NULL');
        $this->nullable('kaheel_orders', 'tier_name_ar', 'VARCHAR(255) NULL');
        $this->nullable('kaheel_orders', 'tier_name_en', 'VARCHAR(255) NULL');
        $this->nullable('kaheel_orders', 'compound_name', 'VARCHAR(255) NULL');
        $this->nullable('kaheel_orders', 'contract_body', 'LONGTEXT NULL');
        $this->nullable('kaheel_orders', 'price_excl', 'DECIMAL(14,2) NULL');
        $this->nullable('kaheel_orders', 'price_incl', 'DECIMAL(14,2) NULL');
        $this->nullable('kaheel_orders', 'deposit_percent', 'DECIMAL(5,2) NULL');
        $this->nullable('kaheel_orders', 'deposit_amount', 'DECIMAL(14,2) NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('kaheel_portal_customers');
    }

    private function nullable(string $table, string $column, string $definition): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }
        try {
            DB::statement("ALTER TABLE `{$table}` MODIFY `{$column}` {$definition}");
        } catch (\Throwable) {
        }
    }
};
