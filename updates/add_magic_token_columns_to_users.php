<?php

namespace Pear\MagicLogin\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class AddMagicTokenColumnsToUsers extends Migration
{
    public function up()
    {
        if (Schema::hasColumn('users', 'pear_magic_token')) {
            return;
        }

        Schema::table('users', function ($table) {
            $table->string('pear_magic_token', 64)->nullable()->index();
            $table->timestamp('pear_magic_token_expires_at')->nullable();
            $table->unsignedTinyInteger('pear_magic_resend_count')->default(0);
            $table->timestamp('pear_magic_first_sent_at')->nullable();
        });
    }

    public function down()
    {
        if (!Schema::hasColumn('users', 'pear_magic_token')) {
            return;
        }

        Schema::table('users', function ($table) {
            $table->dropColumn([
                'pear_magic_token',
                'pear_magic_token_expires_at',
                'pear_magic_resend_count',
                'pear_magic_first_sent_at',
            ]);
        });
    }
}
