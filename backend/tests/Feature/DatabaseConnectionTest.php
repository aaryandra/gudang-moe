<?php

use Illuminate\Support\Facades\DB;

it('uses isolated in-memory SQLite database', function () {
    expect(config('database.default'))->toBe('sqlite');

    expect(config('database.connections.sqlite.database'))
        ->toBe(':memory:');

    expect(DB::connection()->getPdo())->not->toBeNull();
});
