<?php

use EloquentTraits\Tests\Models\Post;
use Illuminate\Support\Carbon;

beforeEach(fn () => createSharedTables());

afterEach(fn () => Carbon::setTestNow());

it('distinguishes drafts, scheduled and published models', function () {
    $draft = Post::create(['title' => 'Draft']);
    $published = Post::create(['title' => 'Published', 'published_at' => now()->subDay()]);
    $scheduled = Post::create(['title' => 'Scheduled', 'published_at' => now()->addDay()]);

    expect(Post::published()->pluck('title')->all())->toBe(['Published'])
        ->and(Post::scheduled()->pluck('title')->all())->toBe(['Scheduled'])
        ->and(Post::draft()->pluck('title')->all())->toBe(['Draft'])
        ->and(Post::unpublished()->count())->toBe(2)
        ->and($draft->isDraft())->toBeTrue()
        ->and($published->isPublished())->toBeTrue()
        ->and($scheduled->isScheduled())->toBeTrue();
});

it('publishes, schedules and unpublishes', function () {
    $post = Post::create(['title' => 'Post']);

    $post->publish(now()->addHour());
    expect($post->isScheduled())->toBeTrue();

    Carbon::setTestNow(now()->addHours(2));
    expect($post->isPublished())->toBeTrue();

    $post->unpublish();
    expect($post->fresh()->isDraft())->toBeTrue();

    $post->publish();
    expect($post->fresh()->isPublished())->toBeTrue();
});
