<?php

use EloquentTraits\Tests\Models\Post;
use EloquentTraits\Tests\Models\User;

beforeEach(function () {
    createSharedTables();
    config()->set('eloquent-traits.userstamps.user_model', User::class);
});

it('tracks the creator and editor', function () {
    $alice = User::create(['name' => 'Alice']);
    $bob = User::create(['name' => 'Bob']);

    $this->actingAs($alice);
    $post = Post::create(['title' => 'Post']);

    $this->actingAs($bob);
    $post->update(['title' => 'Edited']);

    expect($post->created_by)->toBe($alice->id)
        ->and($post->updated_by)->toBe($bob->id)
        ->and($post->creator->name)->toBe('Alice')
        ->and($post->editor->name)->toBe('Bob');
});

it('tracks who soft deleted and clears it on restore', function () {
    $alice = User::create(['name' => 'Alice']);
    $this->actingAs($alice);
    $post = Post::create(['title' => 'Post']);

    $post->delete();
    expect(Post::withTrashed()->find($post->id)->deleted_by)->toBe($alice->id)
        ->and($post->destroyer->name)->toBe('Alice');

    $post->restore();
    expect($post->fresh()->deleted_by)->toBeNull();
});

it('does nothing for guests or when disabled', function () {
    expect(Post::create(['title' => 'Guest'])->created_by)->toBeNull();

    $this->actingAs(User::create(['name' => 'Alice']));
    $post = Post::withoutUserstamps(fn () => Post::create(['title' => 'Silent']));

    expect($post->created_by)->toBeNull();
});
