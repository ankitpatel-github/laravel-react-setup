<?php

use App\Models\User;
use Modules\Blog\Models\Post;

test('guests are redirected to the login page when accessing module routes', function () {
    $response = $this->get(route('blog.index'));

    $response->assertRedirect(route('login'));
});

test('authenticated users can visit module pages', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('blog.index'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page->component('Blog/Index'));
});

test('module models use their own migrations and factories', function () {
    $post = Post::factory()->create(['title' => 'Module post']);

    expect($post->title)->toBe('Module post')
        ->and(Post::count())->toBe(1);
});
