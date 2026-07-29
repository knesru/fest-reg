<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddSportLicenseFieldsToAutoTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('auto', function (Blueprint $table) {
            $table->boolean('pilot_has_sport_license')->default(false)->after('birthdate_shturman');
            $table->string('pilot_sport_license_number', 100)->nullable()->after('pilot_has_sport_license');
            $table->date('pilot_sport_license_birthdate')->nullable()->after('pilot_sport_license_number');
            $table->string('pilot_sport_license_region', 255)->nullable()->after('pilot_sport_license_birthdate');

            $table->boolean('shturman_has_sport_license')->default(false)->after('pilot_sport_license_region');
            $table->string('shturman_sport_license_number', 100)->nullable()->after('shturman_has_sport_license');
            $table->string('shturman_sport_license_region', 255)->nullable()->after('shturman_sport_license_number');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('auto', function (Blueprint $table) {
            $table->dropColumn([
                'pilot_has_sport_license',
                'pilot_sport_license_number',
                'pilot_sport_license_birthdate',
                'pilot_sport_license_region',
                'shturman_has_sport_license',
                'shturman_sport_license_number',
                'shturman_sport_license_region',
            ]);
        });
    }
}
