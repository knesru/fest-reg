<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateAutoWelcomeAndWelcomePageVisitsTables extends Migration
{
    /** Имя таблицы вне кавычек: `auto_welcome` — зарезервированное слово MySQL, в БД используем префикс zhiguli_. */
    const WELCOME_TABLE = 'zhiguli_auto_welcome';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create(self::WELCOME_TABLE, function (Blueprint $table) {
            /* Как в legacy `auto`: id_auto int(11) signed, не UNSIGNED — иначе FK 1215 */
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

        Schema::create('welcome_page_visits', function (Blueprint $table) {
            $table->increments('id');
            $table->char('welcome_key', 36);
            $table->string('entry_route', 16);
            $table->integer('id_auto')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('referer', 512)->nullable();
            $table->timestamps();

            $table->index(['welcome_key', 'created_at']);
            $table->index('id_auto');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('welcome_page_visits');
        Schema::dropIfExists(self::WELCOME_TABLE);
    }
}
