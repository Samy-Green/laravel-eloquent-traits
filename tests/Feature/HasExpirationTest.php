<?php

use EloquentTraits\Tests\Models\Post;
use Illuminate\Support\Carbon;

beforeEach(fn () => createSharedTables());

afterEach(fn () => Carbon::setTestNow());

it('provides expiration scopes', function () {
    Post::create(['title' => 'Never']);
    Post::create(['title' => 'Expired', 'expires_at' => now()->subMinute()]);
    Post::create(['title' => 'Soon', 'expires_at' => now()->addHour()]);
    Post::create(['title' => 'Later', 'expires_at' => now()->addMonth()]);

    expect(Post::expired()->pluck('title')->all())->toBe(['Expired'])
        ->and(Post::notExpired()->pluck('title')->all())->toBe(['Never', 'Soon', 'Later'])
        ->and(Post::expiringWithin('1 day')->pluck('title')->all())->toBe(['Soon']);
});

it('sets, extends and checks the expiration', function () {
    Carbon::setTestNow('2026-01-01 12:00:00');
    $post = Post::create(['title' => 'Post']);

    expect($post->neverExpires())->toBeTrue()
        ->and($post->timeUntilExpiration())->toBeNull();

    $post->expireAt('2 hours');
    expect($post->expires_at->toDateTimeString())->toBe('2026-01-01 14:00:00')
        ->and($post->timeUntilExpiration()->totalMinutes)->toEqual(120);

    $post->extendExpiration(3600);
    expect($post->expires_at->toDateTimeString())->toBe('2026-01-01 15:00:00');

    $post->expire();
    expect($post->isExpired())->toBeTrue()
        ->and($post->timeUntilExpiration()->totalSeconds)->toEqual(0);
});

it('deletes expired models', function () {
    Post::create(['title' => 'Expired', 'expires_at' => now()->subMinute()]);
    Post::create(['title' => 'Valid']);

    expect(Post::deleteExpired())->toBe(1)
        ->and(Post::count())->toBe(1)
        ->and(Post::withTrashed()->count())->toBe(2);
});
