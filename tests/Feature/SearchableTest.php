<?php

use EloquentTraits\Tests\Models\Author;
use EloquentTraits\Tests\Models\Post;

beforeEach(function () {
    createSharedTables();

    $victor = Author::create(['name' => 'Victor Hugo']);
    $emile = Author::create(['name' => 'Émile Zola']);

    Post::create(['title' => 'Les Misérables', 'body' => 'Roman historique', 'author_id' => $victor->id]);
    Post::create(['title' => 'Germinal', 'body' => 'Roman sur la mine', 'author_id' => $emile->id]);
    Post::create(['title' => '100% pur', 'body' => 'snake_case', 'author_id' => null]);
});

it('searches across columns case insensitively', function () {
    expect(Post::search('GERMINAL')->pluck('title')->all())->toBe(['Germinal'])
        ->and(Post::search('roman')->count())->toBe(2);
});

it('requires every word to match', function () {
    expect(Post::search('roman mine')->pluck('title')->all())->toBe(['Germinal']);
});

it('searches through relations', function () {
    expect(Post::search('hugo')->pluck('title')->all())->toBe(['Les Misérables']);
});

it('keeps quoted expressions together', function () {
    expect(Post::search('"sur la mine"')->count())->toBe(1)
        ->and(Post::search('"la roman"')->count())->toBe(0);
});

it('treats wildcards literally', function () {
    expect(Post::search('100%')->pluck('title')->all())->toBe(['100% pur'])
        ->and(Post::search('_')->pluck('title')->all())->toBe(['100% pur'])
        ->and(Post::search('%')->count())->toBe(1);
});

it('ignores blank terms and accepts custom columns', function () {
    expect(Post::search(null)->count())->toBe(3)
        ->and(Post::search('   ')->count())->toBe(3)
        ->and(Post::search('roman', ['title'])->count())->toBe(0);
});
