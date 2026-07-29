<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddStatusToApplicationsKaraokeAndCostume extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('applications_karaoke')) {
            Schema::table('applications_karaoke', function (Blueprint $table) {
                $table->string('status', 16)->default('REG')->after('id');
            });
        }
        if (Schema::hasTable('applications_costume')) {
            Schema::table('applications_costume', function (Blueprint $table) {
                $table->string('status', 16)->default('REG')->after('id');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('applications_karaoke')) {
            Schema::table('applications_karaoke', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
        if (Schema::hasTable('applications_costume')) {
            Schema::table('applications_costume', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
    }
}
