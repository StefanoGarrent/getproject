<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseEngineTest extends TestCase
{
    /** Sebagian hosting memakai MyISAM sebagai bawaan, yang mengabaikan transaksi dan foreign key. */
    public function test_new_tables_use_innodb_even_if_server_default_differs(): void
    {
        $create = '';
        DB::pretend(function () use (&$create) {
            DB::listen(function ($query) use (&$create) {
                $create .= $query->sql;
            });
            DB::getSchemaBuilder()->create('contoh', fn ($table) => $table->id());
        });

        $this->assertStringContainsString('engine = InnoDB', $create);
    }
}
