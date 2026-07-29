<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class DropShowRallyWhatsappFromWelcomeTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasColumn('welcome_page_settings', 'show_rally_whatsapp')) {
            Schema::table('welcome_page_settings', function (Blueprint $table) {
                $table->dropColumn('show_rally_whatsapp');
            });
        }

        if (Schema::hasColumn('zhiguli_auto_welcome', 'show_rally_whatsapp')) {
            Schema::table('zhiguli_auto_welcome', function (Blueprint $table) {
                $table->dropColumn('show_rally_whatsapp');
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
        Schema::table('welcome_page_settings', function (Blueprint $table) {
            $table->boolean('show_rally_whatsapp')->default(false);
        });

        Schema::table('zhiguli_auto_welcome', function (Blueprint $table) {
            $table->boolean('show_rally_whatsapp')->default(false);
        });
    }
}
