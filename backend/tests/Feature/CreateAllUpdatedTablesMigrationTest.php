<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    foreach (['broker_dominance', 'dominance_ratio', 'foreign_domestic_flow'] as $table) {
        Schema::dropIfExists($table);
    }
});

afterEach(function () {
    foreach (['broker_dominance', 'dominance_ratio', 'foreign_domestic_flow'] as $table) {
        Schema::dropIfExists($table);
    }
});

it('creates and seeds the pipeline tables with their composite primary keys', function () {
    $migration = require database_path('migrations/2026_08_24_090023_create_all_updated_table.php');

    $migration->up();

    expect(Schema::hasTable('broker_dominance'))->toBeTrue()
        ->and(Schema::hasTable('dominance_ratio'))->toBeTrue()
        ->and(Schema::hasTable('foreign_domestic_flow'))->toBeTrue()
        ->and(DB::table('broker_dominance')->count())->toBe(2758)
        ->and(DB::table('dominance_ratio')->count())->toBe(2758)
        ->and(DB::table('foreign_domestic_flow')->count())->toBe(2758)
        ->and(DB::table('broker_dominance')
            ->where('netbs_date', '2026-08-10')
            ->where('netbs_stock_code', 'AADI')
            ->value('top_netval'))->toBe(7509950000.0);

    $primaryKeyColumns = collect(DB::select("PRAGMA table_info('broker_dominance')"))
        ->filter(fn (object $column) => $column->pk > 0)
        ->sortBy('pk')
        ->pluck('name')
        ->all();

    expect($primaryKeyColumns)->toBe(['netbs_date', 'netbs_stock_code']);
});
