<?php

use EloquentTraits\Tests\Models\Comment;
use EloquentTraits\Tests\Models\Post;
use EloquentTraits\Tests\Models\PostLog;
use EloquentTraits\Tests\Models\Reply;
use Illuminate\Support\Carbon;

beforeEach(function () {
    createSharedTables();

    $this->post = Post::create(['title' => 'Post']);
    $this->comment = $this->post->comments()->create(['body' => 'c']);
    $this->reply = $this->comment->replies()->create();
    $this->log = $this->post->logs()->create();
});

afterEach(fn () => Carbon::setTestNow());

it('soft deletes children recursively and keeps non soft deletable ones', function () {
    $this->post->delete();

    expect(Comment::count())->toBe(0)
        ->and(Comment::onlyTrashed()->count())->toBe(1)
        ->and(Reply::onlyTrashed()->count())->toBe(1)
        ->and(PostLog::count())->toBe(1);
});

it('force deletes children before the parent', function () {
    $this->post->forceDelete();

    expect(Comment::withTrashed()->count())->toBe(0)
        ->and(Reply::withTrashed()->count())->toBe(0)
        ->and(PostLog::count())->toBe(0);
});

it('restores only the children deleted with the parent', function () {
    Carbon::setTestNow('2026-01-01 10:00:00');
    $older = $this->post->comments()->create(['body' => 'deleted before']);
    $older->delete();

    Carbon::setTestNow('2026-01-02 10:00:00');
    $this->post->delete();
    $this->post->restore();

    expect(Comment::pluck('body')->all())->toBe(['c'])
        ->and(Reply::count())->toBe(1)
        ->and(Comment::onlyTrashed()->pluck('body')->all())->toBe(['deleted before']);
});

it('rejects unsupported relations', function () {
    $post = new class extends Post
    {
        protected $table = 'posts';

        protected array $cascadeDeletes = ['author'];
    };
    $post->fill(['title' => 'x'])->save();

    $post->delete();
})->throws(LogicException::class);
