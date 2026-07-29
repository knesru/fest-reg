<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateApplicationsKaraokeAndApplicationsCostumeTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('applications_karaoke', function (Blueprint $table) {
            $table->increments('id');
            $table->string('participation_type', 10)->default('SOLO');
            $table->string('name', 255);
            $table->string('name_director', 255)->nullable();
            $table->string('phone', 32);
            $table->string('email', 255);
            $table->string('city', 255);
            $table->string('song_name', 255);
            $table->text('description');
            $table->timestamps();
        });

        Schema::create('applications_costume', function (Blueprint $table) {
            $table->increments('id');
            $table->string('participation_type', 10)->default('SOLO');
            $table->string('name', 255);
            $table->string('name_director', 255)->nullable();
            $table->string('phone', 32);
            $table->string('email', 255);
            $table->string('city', 255);
            $table->string('costume_name', 255);
            $table->string('epoch', 255);
            $table->string('style', 255);
            $table->text('description');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('applications_costume');
        Schema::dropIfExists('applications_karaoke');
    }
}
