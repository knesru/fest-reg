<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateWelcomePageSettingsAndMigrateFromAutoWelcome extends Migration
{
    const OLD_WELCOME = 'zhiguli_auto_welcome';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('welcome_page_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('foreign_type', 64);
            $table->bigInteger('foreign_id');
            $table->char('welcome_key', 36);
            $table->boolean('show_org_phone')->default(false);
            $table->boolean('show_fest_telegram_invite')->default(false);
            $table->boolean('show_fest_max_invite')->default(false);
            $table->boolean('show_venue_block')->default(false);
            $table->boolean('show_yandex_maps')->default(false);
            $table->boolean('show_fest_website')->default(false);
            $table->boolean('show_contacts_telegram')->default(false);
            $table->boolean('show_contacts_max')->default(false);
            $table->boolean('show_rally_anketa_url')->default(false);
            $table->boolean('show_rally_max_chat')->default(false);
            $table->boolean('show_rally_private_telegram')->default(false);
            $table->timestamps();

            $table->unique('welcome_key');
            $table->unique(['foreign_type', 'foreign_id']);
        });

        if (Schema::hasTable(self::OLD_WELCOME)) {
            DB::statement("INSERT INTO welcome_page_settings (
                foreign_type, foreign_id, welcome_key,
                show_org_phone, show_fest_telegram_invite, show_fest_max_invite,
                show_venue_block, show_yandex_maps, show_fest_website,
                show_contacts_telegram, show_contacts_max,
                show_rally_anketa_url, show_rally_max_chat, show_rally_private_telegram,
                created_at, updated_at
            ) SELECT
                'auto', id_auto, welcome_key,
                show_org_phone, show_fest_telegram_invite, show_fest_max_invite,
                show_venue_block, show_yandex_maps, show_fest_website,
                show_contacts_telegram, show_contacts_max,
                show_rally_anketa_url, show_rally_max_chat, show_rally_private_telegram,
                created_at, updated_at
            FROM ".self::OLD_WELCOME);
        }

        if (Schema::hasTable('welcome_page_visits')) {
            Schema::table('welcome_page_visits', function (Blueprint $table) {
                $table->string('foreign_type', 64)->nullable()->after('entry_route');
                $table->bigInteger('foreign_id')->nullable()->after('foreign_type');
            });

            DB::statement("UPDATE welcome_page_visits SET foreign_type = 'auto', foreign_id = id_auto WHERE id_auto IS NOT NULL");

            Schema::table('welcome_page_visits', function (Blueprint $table) {
                $table->dropIndex(['id_auto']);
                $table->dropColumn('id_auto');
            });
        }

        if (Schema::hasTable(self::OLD_WELCOME)) {
            Schema::drop(self::OLD_WELCOME);
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::create(self::OLD_WELCOME, function (Blueprint $table) {
            $table->integer('id_auto')->primary();
            $table->char('welcome_key', 36)->unique();
            $table->boolean('show_org_phone')->default(false);
            $table->boolean('show_fest_telegram_invite')->default(false);
            $table->boolean('show_fest_max_invite')->default(false);
            $table->boolean('show_venue_block')->default(false);
            $table->boolean('show_yandex_maps')->default(false);
            $table->boolean('show_fest_website')->default(false);
            $table->boolean('show_contacts_telegram')->default(false);
            $table->boolean('show_contacts_max')->default(false);
            $table->boolean('show_rally_anketa_url')->default(false);
            $table->boolean('show_rally_max_chat')->default(false);
            $table->boolean('show_rally_private_telegram')->default(false);
            $table->timestamps();
            $table->foreign('id_auto')->references('id_auto')->on('auto')->onDelete('cascade');
        });

        if (Schema::hasTable('welcome_page_settings')) {
            DB::statement('INSERT INTO '.self::OLD_WELCOME.' (
                id_auto, welcome_key,
                show_org_phone, show_fest_telegram_invite, show_fest_max_invite,
                show_venue_block, show_yandex_maps, show_fest_website,
                show_contacts_telegram, show_contacts_max,
                show_rally_anketa_url, show_rally_max_chat, show_rally_private_telegram,
                created_at, updated_at
            ) SELECT
                foreign_id, welcome_key,
                show_org_phone, show_fest_telegram_invite, show_fest_max_invite,
                show_venue_block, show_yandex_maps, show_fest_website,
                show_contacts_telegram, show_contacts_max,
                show_rally_anketa_url, show_rally_max_chat, show_rally_private_telegram,
                created_at, updated_at
            FROM welcome_page_settings WHERE foreign_type = \'auto\'');
        }

        if (Schema::hasTable('welcome_page_visits')) {
            Schema::table('welcome_page_visits', function (Blueprint $table) {
                $table->integer('id_auto')->nullable()->after('entry_route');
                $table->index('id_auto');
            });

            DB::table('welcome_page_visits')->where('foreign_type', 'auto')->update([
                'id_auto' => DB::raw('foreign_id'),
            ]);

            Schema::table('welcome_page_visits', function (Blueprint $table) {
                $table->dropColumn(['foreign_type', 'foreign_id']);
            });
        }

        Schema::dropIfExists('welcome_page_settings');
    }
}
