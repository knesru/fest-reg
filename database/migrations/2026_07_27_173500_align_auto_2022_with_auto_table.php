<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AlignAuto2022WithAutoTable extends Migration
{
    /**
     * Приводит auto_2022 к структуре auto (reg2026): спортлицензии и прочие поля.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('auto_2022')) {
            return;
        }

        // Как в auto: пустое значение разрешено
        \Illuminate\Support\Facades\DB::statement(
            "ALTER TABLE `auto_2022` MODIFY `opyt_rally` enum('MASTER','AMATEUR','LADA','') COLLATE utf8_unicode_ci NOT NULL DEFAULT ''"
        );

        Schema::table('auto_2022', function (Blueprint $table) {
            if (!Schema::hasColumn('auto_2022', 'pilot_has_sport_license')) {
                $table->boolean('pilot_has_sport_license')->default(false)->after('birthdate_shturman');
            }
            if (!Schema::hasColumn('auto_2022', 'pilot_sport_license_number')) {
                $table->string('pilot_sport_license_number', 100)->nullable()->after('pilot_has_sport_license');
            }
            if (!Schema::hasColumn('auto_2022', 'pilot_sport_license_birthdate')) {
                $table->date('pilot_sport_license_birthdate')->nullable()->after('pilot_sport_license_number');
            }
            if (!Schema::hasColumn('auto_2022', 'pilot_sport_license_region')) {
                $table->string('pilot_sport_license_region', 255)->nullable()->after('pilot_sport_license_birthdate');
            }
            if (!Schema::hasColumn('auto_2022', 'shturman_has_sport_license')) {
                $table->boolean('shturman_has_sport_license')->default(false)->after('pilot_sport_license_region');
            }
            if (!Schema::hasColumn('auto_2022', 'shturman_sport_license_number')) {
                $table->string('shturman_sport_license_number', 100)->nullable()->after('shturman_has_sport_license');
            }
            if (!Schema::hasColumn('auto_2022', 'shturman_sport_license_region')) {
                $table->string('shturman_sport_license_region', 255)->nullable()->after('shturman_sport_license_number');
            }

            if (!Schema::hasColumn('auto_2022', 'phone_shturman')) {
                $table->string('phone_shturman', 20)->default('')->after('town_shturman');
            }
            if (!Schema::hasColumn('auto_2022', 'about')) {
                $table->text('about')->nullable()->after('color_auto');
            }
            if (!Schema::hasColumn('auto_2022', 'ban')) {
                $table->boolean('ban')->default(false)->after('updated_at');
            }
            if (!Schema::hasColumn('auto_2022', 'ban_reason')) {
                $table->text('ban_reason')->nullable()->after('ban');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (!Schema::hasTable('auto_2022')) {
            return;
        }

        Schema::table('auto_2022', function (Blueprint $table) {
            $columns = [
                'pilot_has_sport_license',
                'pilot_sport_license_number',
                'pilot_sport_license_birthdate',
                'pilot_sport_license_region',
                'shturman_has_sport_license',
                'shturman_sport_license_number',
                'shturman_sport_license_region',
                'phone_shturman',
                'about',
                'ban',
                'ban_reason',
            ];

            $existing = array_filter($columns, function ($column) {
                return Schema::hasColumn('auto_2022', $column);
            });

            if (!empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
}
