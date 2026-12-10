<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SerializationConfigTest extends TestCase
{
    public function test_sessions_use_json_serialization(): void
    {
        $this->assertSame('json', config('session.serialization'));
    }

    public function test_cache_stores_do_not_unserialize_objects(): void
    {
        $path = sys_get_temp_dir() . '/relay-serialization-test-' . uniqid();

        config(['cache.stores.file.path' => $path]);
        Cache::forgetDriver('file');

        try {
            Cache::store('file')->put('k', new \stdClass());

            $this->assertInstanceOf(\__PHP_Incomplete_Class::class, Cache::store('file')->get('k'));
        } finally {
            Cache::forgetDriver('file');
            File::deleteDirectory($path);
        }
    }
}
